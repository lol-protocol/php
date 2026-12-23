<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: la API de la página web.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes (comprobar, carpeta_temporal, crear_arbol).
 */

use ChatLibros\Chat\Dialogo;
use ChatLibros\Ia\GeneradorClaude;
use ChatLibros\Texto\Idioma;
use ChatLibros\Web\Api;
use ChatLibros\Web\HistorialDelCliente;

echo "Api (la página web, sin servidor)\n";
$buenas = ['host' => '127.0.0.1:8080', 'content-type' => 'application/json'];
$json = static fn (array $d): string => json_encode($d, JSON_UNESCAPED_UNICODE) ?: '';
$api = new Api($raiz, $crearGenerador());
$pedir = static fn (Api $a, array $cab, array $d, string $accion = 'preguntar', string $metodo = 'POST'): array
    => $a->manejar($metodo, $accion, $cab, $json($d));
$valido = ['libro' => 'datos/estaticos/ejemplos/muestra.txt', 'pregunta' => '¿qué decía el mensaje?'];

$lista = $api->manejar('GET', 'libros', ['host' => 'localhost:8080'], '');
$entradaMuestra = null;
foreach ($lista['cuerpo']['libros'] ?? [] as $entrada) {
    if (($entrada['id'] ?? '') === 'datos/estaticos/ejemplos/muestra.txt') {
        $entradaMuestra = $entrada;
    }
}
comprobar('lista los libros con título, autor y pasajes', $lista['codigo'] === 200
    && ($entradaMuestra['pasajes'] ?? 0) === 10 && ($entradaMuestra['titulo'] ?? '') === 'Las horas de Tomás');
comprobar('la lista incluye los cuentos de ejemplo en todos los idiomas', count($lista['cuerpo']['libros'] ?? []) >= 10);
$porId = [];
foreach ($lista['cuerpo']['libros'] ?? [] as $entrada) {
    $porId[$entrada['id']] = $entrada;
}
comprobar('cada libro de la lista dice su idioma, y el cuento en inglés es «en»', ($porId['datos/estaticos/ejemplos/muestra-en.txt']['idioma'] ?? '') === 'en'
    && ($porId['datos/estaticos/ejemplos/muestra-ja.txt']['idioma'] ?? '') === 'ja' && ($entradaMuestra['idioma'] ?? '') === 'es');
comprobar('sin tabla de modernización, el libro lo dice (estilos: false)', ($entradaMuestra['estilos'] ?? null) === false);
$textosApi = $lista['cuerpo']['textos'] ?? [];
comprobar('la lista trae los textos de la página en cada idioma que aparece, y en español', isset($textosApi['es'], $textosApi['en'], $textosApi['ja'], $textosApi['ru'])
    && $textosApi['en']['preguntar'] === 'Ask' && $textosApi['es']['preguntar'] === 'Preguntar');
$clavesWeb = array_keys(Idioma::cargar('es')->textosWeb());
$faltan = [];
foreach (Idioma::todos() as $perfil) {
    $propias = $perfil->textosWeb();
    foreach ($clavesWeb as $k) {
        if (($propias[$k] ?? '') === '') {
            $faltan[] = "{$perfil->codigo}:$k";
        }
    }
    foreach (['error.libro', 'error.larga', 'error.ia', 'error.ilegible', 'error.sin-texto', 'cli.cabecera', 'cli.cabecera-coleccion', 'cli.ia', 'cli.estilo', 'cli.escribe'] as $k) {
        if ($perfil->mensaje($k) === '') {
            $faltan[] = "{$perfil->codigo}:$k";
        }
    }
}
comprobar('todos los perfiles traen los mismos textos de la página, de los errores y de la terminal', $faltan === [], implode(', ', array_slice($faltan, 0, 5)));
$marcadoresMalos = [];
foreach (Idioma::todos() as $perfil) {
    foreach (['web.saludo' => '{titulo}', 'web.pasajes' => '{n}', 'web.coleccion' => '{n}', 'web.ilegible' => '{motivo}', 'error.larga' => '{max}', 'error.ia' => '{motivo}', 'cli.cabecera' => '{titulo}', 'cli.cabecera-coleccion' => '{libros}', 'cli.estilo' => '{estilo}'] as $k => $marca) {
        if (!str_contains($perfil->mensaje($k), $marca)) {
            $marcadoresMalos[] = "{$perfil->codigo}:$k";
        }
    }
}
comprobar('cada texto con datos conserva su marcador ({titulo}, {n}, {motivo}…) en todos los idiomas', $marcadoresMalos === [], implode(', ', $marcadoresMalos));
$cuerpoErr = static fn (array $r): string => (string) ($r['cuerpo']['error'] ?? '');
comprobar('un libro que no existe, preguntado en inglés, se rechaza en inglés; en español, en español',
    $cuerpoErr($pedir($api, $buenas, ['libro' => 'datos/estaticos/ejemplos/nada.txt', 'pregunta' => 'What happened to the clockmaker in the story?'])) === 'That book is not available.'
    && $cuerpoErr($pedir($api, $buenas, ['libro' => 'datos/estaticos/ejemplos/nada.txt', 'pregunta' => '¿Qué le pasó al relojero del cuento?'])) === 'Ese libro no está disponible.');
comprobar('una pregunta demasiado larga se rechaza en el idioma de la pregunta, con el máximo',
    str_contains($cuerpoErr($pedir($api, $buenas, ['libro' => 'datos/estaticos/ejemplos/muestra-fr.txt', 'pregunta' => str_repeat('Pourquoi la pendule s’arrête-t-elle ? ', 20)])), 'trop longue')
    && str_contains($cuerpoErr($pedir($api, $buenas, ['libro' => 'datos/estaticos/ejemplos/muestra-fr.txt', 'pregunta' => str_repeat('Pourquoi la pendule s’arrête-t-elle ? ', 20)])), (string) Api::MAX_PREGUNTA));
comprobar('dice que la IA está disponible cuando hay generador', ($lista['cuerpo']['ia']['disponible'] ?? false) === true);
$r = $pedir($api, $buenas, $valido);
comprobar('responde una pregunta válida sin IA', $r['codigo'] === 200 && $r['cuerpo']['modo'] === 'busqueda'
    && str_contains($r['cuerpo']['texto'], '[Capítulo 2: La carta]'));
$r = $pedir($api, $buenas, $valido + ['modo' => 'ia']);
comprobar('con modo ia, responde el generador y trae las citas', $r['codigo'] === 200 && $r['cuerpo']['modo'] === 'ia'
    && $r['cuerpo']['texto'] === 'Respuesta redactada.' && $r['cuerpo']['citas'] !== []);
comprobar('acepta localhost, 127.0.0.1 y [::1], con o sin puerto', array_reduce(
    ['localhost', 'localhost:8080', '127.0.0.1', '[::1]:9000'],
    static fn (bool $ok, string $h): bool => $ok && $api->manejar('GET', 'libros', ['host' => $h], '')['codigo'] === 200,
    true,
));
comprobar('rechaza un Host ajeno (DNS rebinding)', $api->manejar('GET', 'libros', ['host' => 'evil.example.com'], '')['codigo'] === 403
    && $api->manejar('GET', 'libros', [], '')['codigo'] === 403);
comprobar('rechaza un Origin ajeno', $pedir($api, $buenas + ['origin' => 'http://evil.example.com'], $valido)['codigo'] === 403
    && $pedir($api, $buenas + ['origin' => 'http://127.0.0.1:9999'], $valido)['codigo'] === 403);
comprobar('acepta el Origin del mismo sitio', $pedir($api, $buenas + ['origin' => 'http://127.0.0.1:8080'], $valido)['codigo'] === 200);
comprobar('el POST exige application/json (no formularios)', $api->manejar('POST', 'preguntar', ['host' => '127.0.0.1:8080', 'content-type' => 'application/x-www-form-urlencoded'], 'libro=x')['codigo'] === 415
    && $api->manejar('POST', 'preguntar', ['host' => '127.0.0.1:8080'], '{}')['codigo'] === 415);
comprobar('un JSON roto es 400', $api->manejar('POST', 'preguntar', $buenas, '{no es json')['codigo'] === 400);
comprobar('solo se pueden elegir libros de la lista', $pedir($api, $buenas, ['libro' => '../../etc/passwd'] + $valido)['codigo'] === 404
    && $pedir($api, $buenas, ['libro' => '/etc/passwd'] + $valido)['codigo'] === 404
    && $pedir($api, $buenas, ['libro' => 'datos/estaticos/ejemplos/../composer.json'] + $valido)['codigo'] === 404
    && $pedir($api, $buenas, ['libro' => ['x']] + $valido)['codigo'] === 404);
comprobar('pregunta vacía, no texto o demasiado larga es 400', $pedir($api, $buenas, ['pregunta' => '  '] + $valido)['codigo'] === 400 && $pedir($api, $buenas, ['pregunta' => '　'] + $valido)['codigo'] === 400
    && $pedir($api, $buenas, ['pregunta' => 5] + $valido)['codigo'] === 400
    && $pedir($api, $buenas, ['pregunta' => str_repeat('a', Api::MAX_PREGUNTA + 1)] + $valido)['codigo'] === 400
    && $pedir($api, $buenas, ['pregunta' => str_repeat('a', Api::MAX_PREGUNTA)] + $valido)['codigo'] === 200);
comprobar('un modo desconocido es 400', $pedir($api, $buenas, ['modo' => 'otro'] + $valido)['codigo'] === 400);
$enJapones = $pedir($api, $buenas, ['libro' => 'datos/estaticos/ejemplos/muestra-ja.txt', 'pregunta' => '手紙には何が書いてありましたか？']);
comprobar('la web responde en el idioma del libro (japonés)', $enJapones['codigo'] === 200 && str_starts_with($enJapones['cuerpo']['texto'] ?? '', '本にはこう書かれています：')
    && str_contains($enJapones['cuerpo']['texto'], '手紙'), $enJapones['cuerpo']['texto'] ?? '');
comprobar('un estilo desconocido es 400', $pedir($api, $buenas, ['estilo' => 'barroco'] + $valido)['codigo'] === 400);
comprobar('un estilo válido se acepta aunque el libro no tenga estilos', $pedir($api, $buenas, ['estilo' => 'original'] + $valido)['codigo'] === 200);
comprobar('un historial mal formado es 400', $pedir($api, $buenas, ['historial' => 'x'] + $valido)['codigo'] === 400
    && $pedir($api, $buenas, ['historial' => [['pregunta' => 'a']]] + $valido)['codigo'] === 400
    && $pedir($api, $buenas, ['historial' => [['pregunta' => str_repeat('a', HistorialDelCliente::MAX_TURNO + 1), 'respuesta' => 'b']]] + $valido)['codigo'] === 400
    && $pedir($api, $buenas, ['historial' => array_fill(0, 2 * Dialogo::MAX_HISTORIAL + 1, ['pregunta' => 'a', 'respuesta' => 'b'])] + $valido)['codigo'] === 400);
comprobar('un cuerpo enorme es 413', $api->manejar('POST', 'preguntar', $buenas, str_repeat(' ', Api::MAX_CUERPO + 1))['codigo'] === 413);
comprobar('acción desconocida es 404 y el método equivocado, 405', $api->manejar('GET', 'otra', $buenas, '')['codigo'] === 404
    && $api->manejar('POST', 'libros', $buenas, '')['codigo'] === 405 && $api->manejar('GET', 'preguntar', $buenas, '')['codigo'] === 405);
if (!GeneradorClaude::disponible()) {
    $sinGenerador = new Api($raiz);
    $r = $pedir($sinGenerador, $buenas, $valido + ['modo' => 'ia']);
    comprobar('sin SDK ni clave, el modo ia es 409 con el motivo', $r['codigo'] === 409 && str_contains($r['cuerpo']['error'] ?? '', 'no está disponible'));
    comprobar('sin SDK ni clave, la lista dice que la IA no está disponible', ($sinGenerador->manejar('GET', 'libros', ['host' => 'localhost'], '')['cuerpo']['ia']['disponible'] ?? true) === false);
}
