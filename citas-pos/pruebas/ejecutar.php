<?php

declare(strict_types=1);

/**
 * Pruebas de citas-pos, sin dependencias. Uso: php citas-pos/pruebas/ejecutar.php
 *
 * Corren los scripts de bin/ como procesos aparte. Los que leen datos/ de su propia carpeta
 * (paleta, prototipo, generador) se prueban sobre una copia temporal del proyecto, para poder
 * romper los datos sin tocar los reales. Los validadores de citas y de revisiones aceptan la ruta
 * del archivo, así que se prueban con archivos temporales.
 */

const RAIZ = __DIR__ . '/..';

require_once RAIZ . '/src/cargar.php';

/** El «hoy» con el que corren los scripts en las pruebas, para que no dependan del reloj (ver CITAS_POS_HOY). */
const HOY_EN_PRUEBAS = '2026-11-06';
putenv('CITAS_POS_HOY=' . HOY_EN_PRUEBAS);

/** @var list<string> carpetas temporales por borrar al terminar */
$GLOBALS['temporales'] = [];

register_shutdown_function(static function (): void {
    foreach ($GLOBALS['temporales'] as $dir) {
        borrar($dir);
    }
});

function igual(mixed $esperado, mixed $obtenido): void
{
    if ($esperado !== $obtenido) {
        throw new RuntimeException('esperado ' . var_export($esperado, true) . ', obtenido ' . var_export($obtenido, true));
    }
}

function verdadero(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function borrar(string $ruta): void
{
    if (is_file($ruta) || is_link($ruta)) {
        unlink($ruta);
        return;
    }
    if (!is_dir($ruta)) {
        return;
    }
    foreach (scandir($ruta) ?: [] as $e) {
        if ($e !== '.' && $e !== '..') {
            borrar($ruta . '/' . $e);
        }
    }
    rmdir($ruta);
}

function copiar(string $origen, string $destino): void
{
    if (is_file($origen)) {
        copy($origen, $destino);
        return;
    }
    mkdir($destino, 0775, true);
    foreach (scandir($origen) ?: [] as $e) {
        if ($e !== '.' && $e !== '..') {
            copiar($origen . '/' . $e, $destino . '/' . $e);
        }
    }
}

function temporal(): string
{
    $dir = sys_get_temp_dir() . '/citas-pos-pruebas-' . bin2hex(random_bytes(6));
    mkdir($dir, 0775, true);
    $GLOBALS['temporales'][] = $dir;
    return $dir;
}

/** Una copia del proyecto para romperla: bin/, src/, datos/, web/ y generado/. */
function proyecto(): string
{
    $dir = temporal();
    foreach (['bin', 'src', 'datos', 'web', 'generado'] as $carpeta) {
        copiar(RAIZ . '/' . $carpeta, $dir . '/' . $carpeta);
    }
    return $dir;
}

/**
 * @param list<string> $argumentos
 * @return array{int, string} código de salida y lo que escribió (salida y errores juntos)
 */
function correr(string $script, array $argumentos = [], ?string $hoy = null): array
{
    $orden = 'CITAS_POS_HOY=' . escapeshellarg($hoy ?? HOY_EN_PRUEBAS) . ' ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script);
    foreach ($argumentos as $a) {
        $orden .= ' ' . escapeshellarg($a);
    }
    exec($orden . ' 2>&1', $lineas, $codigo);
    return [$codigo, implode("\n", $lineas)];
}

/** @return array{int, string} */
function correr_node(string $archivo): array
{
    exec('node --check ' . escapeshellarg($archivo) . ' 2>&1', $lineas, $codigo);
    return [$codigo, implode("\n", $lineas)];
}

/** @param array{int, string} $r */
function pasa(array $r, string $trozo = ''): void
{
    verdadero($r[0] === 0, 'debía pasar y salió con código ' . $r[0] . ': ' . $r[1]);
    verdadero($trozo === '' || str_contains($r[1], $trozo), 'no dice «' . $trozo . '»: ' . $r[1]);
}

/** @param array{int, string} $r */
function rechaza(array $r, string $trozo): void
{
    verdadero($r[0] === 1, 'debía fallar con código 1 y salió con ' . $r[0] . ': ' . $r[1]);
    verdadero(str_contains($r[1], $trozo), 'no dice «' . $trozo . '»: ' . $r[1]);
}

/**
 * Rompe la primera frase de datos/ejemplos.json de una copia del proyecto con $cambio y comprueba que $script la
 * rechaza con un mensaje que contenga $trozo.
 *
 * @param callable(array<string, mixed>): array<string, mixed> $cambio recibe la primera frase y devuelve la rota
 */
function romperFrase(string $script, callable $cambio, string $trozo): void
{
    $dir = proyecto();
    $e = leerJson($dir . '/datos/estaticos/ejemplos.json');
    $e['ejemplos'][0]['frases'][0] = $cambio($e['ejemplos'][0]['frases'][0]);
    escribirJson($dir . '/datos/estaticos/ejemplos.json', $e);
    rechaza(correr($dir . '/bin/' . $script), $trozo);
}

function escribirJson(string $ruta, mixed $datos): void
{
    file_put_contents($ruta, json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n");
}

// --- citas -------------------------------------------------------------------------------------

/** @param array<string, mixed> $cambios */
function cita(string $id, array $cambios = []): array
{
    return array_merge([
        'id' => $id, 'idioma' => 'spa', 'texto' => null, 'autor' => 'Autora de Prueba', 'fallecimiento' => 1800,
        'obra' => 'Obra de Prueba', 'ubicacion' => 'u', 'edicion' => null, 'fuentes' => [],
        'dominio_publico' => 'ok', 'tema' => ['t'], 'etiquetas' => null, 'estado' => 'sin-verificar',
        'por_comprobar' => ['x'],
    ], $cambios);
}

/** @return array<string, string|bool> */
function fuente(string $sitio): array
{
    return ['nombre' => 'S', 'url' => "https://$sitio/x", 'consultada' => '2026-10-26', 'coincide' => true];
}

const ETIQUETAS_DE_PRUEBA = [['Una', 'DET'], ['frase', 'NOUN'], ['de', 'ADP'], ['prueba', 'NOUN'], ['con', 'ADP'], ['seis', 'NUM'], ['palabras', 'NOUN']];

/** @param array<string, mixed> $cambios */
function verificada(string $id, array $cambios = []): array
{
    return cita($id, array_merge([
        'estado' => 'verificada', 'texto' => 'Una frase de prueba con seis palabras', 'edicion' => 'Ed. 1900',
        'fuentes' => [fuente('a.org'), fuente('b.org')],
    ], $cambios));
}

function palabrasDe(int $n): string
{
    return implode(' ', array_fill(0, $n, 'palabra'));
}

/** @param list<array<string, mixed>> $citas */
function correrComprobarCitas(array $citas, ?string $hoy = null): array
{
    $archivo = temporal() . '/citas.json';
    escribirJson($archivo, ['citas' => $citas]);
    return correr(RAIZ . '/bin/comprobar-citas.php', [$archivo], $hoy);
}

// --- revisiones --------------------------------------------------------------------------------

function correrComprobarRevisiones(string $filas, string $cabecera = 'idioma,alcance,elemento,veredicto,revisor,fecha,nota', ?string $hoy = null, ?string $proyecto = null): array
{
    $archivo = temporal() . '/revisiones.csv';
    file_put_contents($archivo, $cabecera . "\n" . $filas);
    return correr(($proyecto ?? RAIZ) . '/bin/comprobar-revisiones.php', [$archivo], $hoy);
}

// --- pruebas -----------------------------------------------------------------------------------

$pruebas = [];

$pruebas['Los datos del repositorio pasan todos los comprobadores'] = function (): void {
    pasa(correr(RAIZ . '/bin/comprobar-paleta.php'), 'Paleta correcta');
    pasa(correr(RAIZ . '/bin/prototipo.php', ['--comprobar']), 'al día');
    pasa(correr(RAIZ . '/bin/render.php', ['--comprobar']), 'al día');
    pasa(correr(RAIZ . '/bin/comprobar-citas.php'), 'Citas correctas');
    pasa(correr(RAIZ . '/bin/comprobar-revisiones.php'), 'Registro correcto');
};

$pruebas['datos/idiomas.json tiene 30 idiomas, con códigos de 3 y de 2 letras únicos'] = function (): void {
    $idiomas = leerJson(RAIZ . '/datos/estaticos/idiomas.json')['idiomas'];
    igual(30, count($idiomas));
    foreach (['codigo' => '/^[a-z]{3}$/', 'codigo2' => '/^[a-z]{2}$/'] as $campo => $patron) {
        $valores = array_column($idiomas, $campo);
        igual(30, count(array_unique($valores)));
        foreach ($valores as $v) {
            verdadero(preg_match($patron, $v) === 1, "$campo mal formado: $v");
        }
    }
};

// Citas: lo que debe pasar, incluidos los límites exactos.
$pasan = [
    'una cita verificada correcta, con etiquetas' => [verificada('spa-v1', ['etiquetas' => ETIQUETAS_DE_PRUEBA])],
    'el texto más corto permitido: 6 palabras' => [verificada('spa-v1', ['texto' => palabrasDe(6)])],
    'el texto más largo permitido: 20 palabras' => [verificada('spa-v1', ['texto' => palabrasDe(20)])],
    'un autor fallecido en 1925, el último año admitido' => [cita('spa-s1', ['fallecimiento' => 1925])],
    'una cita descartada de un autor reciente, con motivo' => [cita('spa-d1', ['estado' => 'descartada', 'fallecimiento' => 1976, 'motivo_descarte' => 'protegido'])],
    'una cita sin verificar, sin texto y con lo que falta' => [cita('spa-s1')],
];
// Chino: sin espacios, el largo se cuenta con las etiquetas que no son puntuación.
const ETIQUETAS_ZHO = [['春眠', 'NOUN'], ['不', 'ADV'], ['觉', 'VERB'], ['晓', 'NOUN'], ['，', 'PUNCT'], ['处处', 'ADV'], ['闻', 'VERB'], ['啼鸟', 'NOUN']];
function verificadaEnChino(array $cambios = []): array
{
    return verificada('zho-v1', array_merge(['idioma' => 'zho', 'texto' => '春眠不觉晓，处处闻啼鸟', 'etiquetas' => ETIQUETAS_ZHO], $cambios));
}
$pasan['una verificada en chino de 7 palabras (la coma no cuenta)'] = [verificadaEnChino()];
foreach ($pasan as $nombre => $citas) {
    $pruebas["comprobar-citas acepta $nombre"] = function () use ($citas): void {
        pasa(correrComprobarCitas($citas), 'Citas correctas');
    };
}

// Citas: cada regla que debe rechazar.
$sinAutor = cita('spa-m1');
unset($sinAutor['autor']);
$rechazan = [
    'una verificada con una sola fuente' => [[verificada('spa-m1', ['fuentes' => [fuente('a.org')]])], 'al menos dos fuentes de sitios distintos'],
    'una verificada con dos fuentes del mismo sitio' => [[verificada('spa-m1', ['fuentes' => [fuente('a.org'), fuente('a.org')]])], 'al menos dos fuentes de sitios distintos'],
    'una verificada sin fuentes' => [[verificada('spa-m1', ['fuentes' => []])], 'al menos dos fuentes de sitios distintos'],
    'una verificada con 5 palabras' => [[verificada('spa-m1', ['texto' => palabrasDe(5)])], 'el texto tiene 5 palabras'],
    'una verificada con 21 palabras' => [[verificada('spa-m1', ['texto' => palabrasDe(21)])], 'el texto tiene 21 palabras'],
    'una verificada sin texto' => [[verificada('spa-m1', ['texto' => null])], 'necesita su texto exacto'],
    'una verificada sin edición' => [[verificada('spa-m1', ['edicion' => ''])], 'necesita la edición'],
    'una fuente sin https' => [[verificada('spa-m1', ['fuentes' => [array_merge(fuente('a.org'), ['url' => 'http://a.org/x']), fuente('b.org')]])], 'la fuente 1 necesita'],
    'una fuente con fecha imposible' => [[verificada('spa-m1', ['fuentes' => [array_merge(fuente('a.org'), ['consultada' => '2026-13-40']), fuente('b.org')]])], 'la fuente 1 necesita'],
    'una fuente que no coincide' => [[verificada('spa-m1', ['fuentes' => [array_merge(fuente('a.org'), ['coincide' => false]), fuente('b.org')]])], 'la fuente 1 necesita'],
    'un autor fallecido en 1926' => [[cita('spa-m1', ['fallecimiento' => 1926])], 'murió en 1926'],
    'un autor fallecido en 1976' => [[cita('spa-m1', ['fallecimiento' => 1976])], 'murió en 1976'],
    'una cita sin verificar que no dice qué falta' => [[cita('spa-m1', ['por_comprobar' => []])], 'qué falta comprobar'],
    'una descartada sin motivo' => [[cita('spa-m1', ['estado' => 'descartada'])], 'necesita motivo_descarte'],
    'etiquetas que no reconstruyen el texto' => [[verificada('spa-m1', ['etiquetas' => [['Una', 'DET'], ['otra', 'NOUN']]])], 'no reconstruyen el texto'],
    'una categoría que no es UPOS' => [[verificada('spa-m1', ['etiquetas' => [['Una', 'ARTICULO']]])], 'cada etiqueta debe ser'],
    'etiquetas sin texto' => [[cita('spa-m1', ['etiquetas' => [['x', 'NOUN']]])], 'no puede tener etiquetas sin texto'],
    'un id de otro idioma' => [[cita('eng-m1')], 'el id debe ser'],
    'un idioma desconocido' => [[cita('xxx-m1', ['idioma' => 'xxx'])], 'idioma desconocido'],
    'un id repetido' => [[cita('spa-m1'), cita('spa-m1')], 'está repetido'],
    'un id con un salto de línea al final' => [[cita("spa-m1\n")], 'el id debe ser'],
    'un estado desconocido' => [[cita('spa-m1', ['estado' => 'quizá'])], 'estado desconocido'],
    'un tema vacío' => [[cita('spa-m1', ['tema' => []])], 'tema debe ser una lista'],
    'un dominio público sin explicar' => [[cita('spa-m1', ['dominio_publico' => ''])], 'dominio_publico debe explicar'],
    'un campo que falta' => [[$sinAutor], 'faltan campos: autor'],
];
$rechazan['una verificada en chino con 3 palabras'] = [[verificadaEnChino(['texto' => '春眠不', 'etiquetas' => [['春眠', 'NOUN'], ['不', 'ADV']]])], 'el texto tiene 2 palabras'];
foreach ($rechazan as $nombre => [$citas, $mensaje]) {
    $pruebas["comprobar-citas rechaza $nombre"] = function () use ($citas, $mensaje): void {
        rechaza(correrComprobarCitas($citas), $mensaje);
    };
}

// elementosAprobados(): lo que cuenta como revisado para el generador.
$pruebas['aprobadas: correcto y corregido aprueban'] = function (): void {
    $archivo = temporal() . '/r.csv';
    file_put_contents($archivo, "idioma,alcance,elemento,veredicto,revisor,fecha,nota\nspa,cita,spa-1,correcto,Ana,2026-10-26,\nspa,cita,spa-2,corregido,Ana,2026-10-26,\n");
    igual(['spa|cita|spa-1' => true, 'spa|cita|spa-2' => true], elementosAprobados($archivo));
};
$pruebas['aprobadas: un «corregir» o «dudoso» de otro revisor bloquea aunque haya un «correcto»'] = function (): void {
    $archivo = temporal() . '/r.csv';
    file_put_contents($archivo, "idioma,alcance,elemento,veredicto,revisor,fecha,nota\n"
        . "spa,cita,spa-1,correcto,Ana,2026-10-26,\nspa,cita,spa-1,corregir,Bob,2026-10-26,cambia una coma\n"
        . "spa,cita,spa-2,dudoso,Bob,2026-10-26,no sé\nspa,cita,spa-2,correcto,Ana,2026-10-26,\n"
        . "spa,cita,spa-3,correcto,Ana,2026-10-26,\n");
    igual(['spa|cita|spa-3' => true], elementosAprobados($archivo));
};

// El largo del texto: un signo suelto no es una palabra, y en singular se dice «palabra».
$pruebas['comprobar-citas: un signo suelto («—») no cuenta como palabra'] = function (): void {
    rechaza(correrComprobarCitas([verificada('spa-p1', ['texto' => 'Una — frase — de — prueba — con'])]), 'el texto tiene 5 palabras');
    pasa(correrComprobarCitas([verificada('spa-p2', ['texto' => 'Una — frase — de — prueba con seis'])]), 'Citas correctas');
};
$pruebas['comprobar-citas: el mensaje dice «1 palabra» en singular'] = function (): void {
    rechaza(correrComprobarCitas([verificada('spa-p3', ['texto' => 'Hola'])]), 'el texto tiene 1 palabra;');
};
$pruebas['datos/idiomas.json: solo el chino, el japonés y el tailandés van sin espacios'] = function (): void {
    $sin = array_column(array_filter(leerJson(DATOS_ESTATICOS . '/idiomas.json')['idiomas'], static fn (array $i): bool => !empty($i['sin_espacios'])), 'codigo');
    sort($sin);
    igual(['jpn', 'tha', 'zho'], $sin);
};
$pruebas['comprobar-citas: un japonés sin etiquetas se cuenta con intl (o avisa de que hacen falta las etiquetas)'] = function (): void {
    $japones = verificada('jpn-i1', ['idioma' => 'jpn', 'texto' => '今日は天気がいいので散歩に行きます']);
    if (class_exists('IntlBreakIterator')) {
        pasa(correrComprobarCitas([$japones]), 'Citas correctas');
    } else {
        rechaza(correrComprobarCitas([$japones]), 'hacen falta las etiquetas');
    }
};

// Las fuentes: «sitios distintos» se mide por el dominio principal.
$pruebas['dominioPrincipal: sin mayúsculas, sin www. ni subdominios, y con los sufijos de dos niveles'] = function (): void {
    $casos = [
        'https://es.wikisource.org/wiki/X' => 'wikisource.org',
        'https://EN.Wikisource.ORG/x' => 'wikisource.org',
        'https://www.gutenberg.org:443/ebooks/1' => 'gutenberg.org',
        'https://gutenberg.org./x' => 'gutenberg.org',
        'https://www.cervantesvirtual.com/obra' => 'cervantesvirtual.com',
        'https://archivo.example.co.uk/x' => 'example.co.uk',
        'https://a.b.example.com.mx/x' => 'example.com.mx',
        'https://localhost/x' => 'localhost',
    ];
    $obtenidos = [];
    foreach (array_keys($casos) as $url) {
        $obtenidos[$url] = dominioPrincipal($url);
    }
    igual($casos, $obtenidos);
};
foreach ([
    'a.org y A.ORG' => ['a.org', 'A.ORG'],
    'es.wikisource.org y www.es.wikisource.org' => ['es.wikisource.org', 'www.es.wikisource.org'],
    'es.wikisource.org y en.wikisource.org' => ['es.wikisource.org', 'en.wikisource.org'],
    'gutenberg.org y www.gutenberg.org' => ['gutenberg.org', 'www.gutenberg.org'],
] as $nombre => [$a, $b]) {
    $pruebas["comprobar-citas rechaza dos fuentes que son del mismo sitio: $nombre"] = function () use ($a, $b): void {
        rechaza(correrComprobarCitas([verificada('spa-m1', ['fuentes' => [fuente($a), fuente($b)]])]), 'al menos dos fuentes de sitios distintos');
    };
}
$pruebas['comprobar-citas acepta dos fuentes de sitios distintos'] = function (): void {
    pasa(correrComprobarCitas([verificada('spa-m1', ['fuentes' => [fuente('www.gutenberg.org'), fuente('www.cervantesvirtual.com')]])]), 'Citas correctas');
};
$pruebas['comprobar-citas rechaza una fuente cuya url no tiene dominio'] = function (): void {
    rechaza(correrComprobarCitas([verificada('spa-m1', ['fuentes' => [array_merge(fuente('a.org'), ['url' => 'https:///x']), fuente('b.org')]])]), 'necesita una url con dominio');
};

// Las fechas y el año de corte salen de «hoy», que se fija para que las pruebas no dependan del reloj.
$pruebas['comprobar-citas: el último año de fallecimiento avanza con el año (vida+100: el de hoy menos 101)'] = function (): void {
    $de = static fn (int $anio): array => [cita('spa-a1', ['fallecimiento' => $anio])];
    pasa(correrComprobarCitas($de(1925), '2026-11-06'), 'Citas correctas');
    rechaza(correrComprobarCitas($de(1926), '2026-11-06'), 'solo entran fallecidos hasta 1925');
    rechaza(correrComprobarCitas($de(1926), '2026-12-31'), 'solo entran fallecidos hasta 1925');
    pasa(correrComprobarCitas($de(1926), '2027-01-01'), 'Citas correctas');
    rechaza(correrComprobarCitas($de(1927), '2027-01-01'), 'solo entran fallecidos hasta 1926');
};
$pruebas['ultimoAnioDeFallecimiento() sale del año de hoy'] = function (): void {
    foreach (['2026-11-06' => 1925, '2026-12-31' => 1925, '2027-01-01' => 1926, '2030-06-15' => 1929] as $hoy => $esperado) {
        putenv('CITAS_POS_HOY=' . $hoy);
        $obtenido = ultimoAnioDeFallecimiento();
        putenv('CITAS_POS_HOY=' . HOY_EN_PRUEBAS);
        igual($esperado, $obtenido);
    }
};
$pruebas['comprobar-citas: una fuente consultada después de hoy se rechaza, y la de hoy se acepta'] = function (): void {
    $con = static fn (string $fecha): array => [verificada('spa-f1', ['fuentes' => [array_merge(fuente('a.org'), ['consultada' => $fecha]), fuente('b.org')]])];
    pasa(correrComprobarCitas($con('2026-11-06')), 'Citas correctas');
    rechaza(correrComprobarCitas($con('2026-11-07')), 'la fuente 1 necesita');
    rechaza(correrComprobarCitas($con('2099-01-01')), 'no posterior a hoy');
};
$pruebas['comprobar-revisiones: una revisión fechada después de hoy se rechaza, y la de hoy se acepta'] = function (): void {
    pasa(correrComprobarRevisiones("spa,etiquetas,spa-1,correcto,Ana,2026-11-06,\n"), '1 fila(s)');
    rechaza(correrComprobarRevisiones("spa,etiquetas,spa-1,correcto,Ana,2026-11-07,\n"), 'es posterior a hoy');
    rechaza(correrComprobarRevisiones("spa,etiquetas,spa-1,correcto,Ana,2099-01-01,\n"), 'es posterior a hoy');
};
$pruebas['una CITAS_POS_HOY que no es una fecha la avisan los dos validadores'] = function (): void {
    rechaza(correr(RAIZ . '/bin/comprobar-citas.php', [], 'ayer'), 'CITAS_POS_HOY');
    rechaza(correr(RAIZ . '/bin/comprobar-revisiones.php', [], 'ayer'), 'CITAS_POS_HOY');
};

// lang y escritura: lo que acaba en un atributo HTML.
$pruebas['langValido y escrituraValida'] = function (): void {
    foreach (['es', 'eng', 'zh-Hans', 'sr-Latn'] as $bien) {
        verdadero(esLangValido($bien), "lang $bien debía valer");
    }
    foreach (['', 'E', 'español', 'es"', 'es" onfocus="x', 'zh-hans', 'zh-Han', 'es-', ' es', "es\n"] as $mal) {
        verdadero(!esLangValido($mal), 'lang «' . $mal . '» no debía valer');
    }
    foreach (['Hans', 'Latn', 'Arab'] as $bien) {
        verdadero(esEscrituraValida($bien), "escritura $bien debía valer");
    }
    foreach (['hans', 'HANS', 'Han', 'Hanss', '<script>', 'Han"', '', null, 5] as $mal) {
        verdadero(!esEscrituraValida($mal), 'escritura ' . var_export($mal, true) . ' no debía valer');
    }
};
$pruebas['comprobar-citas rechaza una escritura que no es un código ISO 15924, y acepta Hans'] = function (): void {
    foreach (['<script>x</script>', 'hans', 'Han', 'x" onfocus="y'] as $mala) {
        rechaza(correrComprobarCitas([cita('spa-e1', ['escritura' => $mala])]), 'escritura debe ser un código ISO 15924');
    }
    pasa(correrComprobarCitas([cita('spa-e1', ['escritura' => 'Latn'])]), 'Citas correctas');
    pasa(correrComprobarCitas([cita('spa-e1', ['escritura' => null])]), 'Citas correctas');
};
$pruebas['render y prototipo rechazan un lang que cerraría el atributo (en las frases de prueba)'] = function (): void {
    $dir = proyecto();
    $e = leerJson($dir . '/datos/estaticos/ejemplos.json');
    $e['ejemplos'][0]['html'] = 'es" onfocus="alert(1)" x="';
    escribirJson($dir . '/datos/estaticos/ejemplos.json', $e);
    rechaza(correr($dir . '/bin/render.php'), 'no es un valor válido para lang');
    rechaza(correr($dir . '/bin/prototipo.php'), 'no es un valor válido para lang');
};
$pruebas['render rechaza una cita aprobada con una escritura que inyectaría atributos, aunque el validador no la haya visto'] = function (): void {
    $dir = proyecto();
    $c = leerJson($dir . '/datos/dinamicos/citas.json');
    $c['citas'][] = verificadaEnChino(['escritura' => 'x" onfocus="y']);
    escribirJson($dir . '/datos/dinamicos/citas.json', $c);
    file_put_contents($dir . '/datos/dinamicos/revisiones.csv', "zho,cita,zho-v1,correcto,Ana,2026-10-26,\nzho,etiquetas,zho-v1,correcto,Ana,2026-10-26,\n", FILE_APPEND);
    rechaza(correr($dir . '/bin/render.php'), 'no es un valor válido para lang');
};

// El registro solo admite revisar lo que ya existe.
$pruebas['comprobar-revisiones rechaza revisar el texto o las etiquetas de una cita que aún no los tiene'] = function (): void {
    rechaza(correrComprobarRevisiones("spa,cita,spa-c1,correcto,Ana,2026-10-26,\n"), 'aún no tiene texto que revisar con el alcance cita');
    rechaza(correrComprobarRevisiones("spa,traduccion,spa-c1,correcto,Ana,2026-10-26,\n"), 'aún no tiene texto que revisar con el alcance traduccion');
    rechaza(correrComprobarRevisiones("spa,etiquetas,spa-c1,correcto,Ana,2026-10-26,\n"), 'aún no tiene etiquetas que revisar con el alcance etiquetas');
};
$pruebas['comprobar-revisiones: una cita con texto admite revisar el texto, y sin etiquetas aún no admite revisar las etiquetas'] = function (): void {
    $dir = proyecto();
    $c = leerJson($dir . '/datos/dinamicos/citas.json');
    $c['citas'][] = verificada('spa-v2', ['texto' => 'Una frase de prueba con seis palabras']);
    escribirJson($dir . '/datos/dinamicos/citas.json', $c);
    pasa(correrComprobarRevisiones("spa,cita,spa-v2,correcto,Ana,2026-10-26,\n", proyecto: $dir), '1 fila(s)');
    rechaza(correrComprobarRevisiones("spa,etiquetas,spa-v2,correcto,Ana,2026-10-26,\n", proyecto: $dir), 'aún no tiene etiquetas que revisar');
};

// Revisiones.
$pruebas['comprobar-revisiones acepta filas correctas, con comillas y comas en la nota'] = function (): void {
    pasa(correrComprobarRevisiones(
        "spa,etiquetas,spa-1,correcto,Ana,2026-10-26,\n"
        . "spa,etiquetas,spa-2,corregir,Ana,2026-10-26,\"«no» aquí es ADV, no PART\"\n"
        . "eng,etiquetas,eng-1,dudoso,Bob,2026-10-26,\"¿\"\"small\"\" ADJ o NOUN?\"\n"
        . "spa,cita,spa-v1,dudoso,Ana,2026-10-26,puntuación\n"
        . "spa,etiquetas,spa-v1,correcto,Ana,2026-10-26,\n",
        proyecto: proyectoConCita()[0]
    ), '5 fila(s)');
};
$pruebas['comprobar-revisiones acepta una fecha de año bisiesto'] = function (): void {
    pasa(correrComprobarRevisiones("spa,etiquetas,spa-1,correcto,Ana,2024-02-29,\n"), '1 fila(s)');
};

$filasMalas = [
    'un idioma de 2 letras' => ["es,etiquetas,spa-1,correcto,Ana,2026-10-26,\n", 'idioma desconocido'],
    'un alcance desconocido' => ["spa,foo,spa-1,correcto,Ana,2026-10-26,\n", 'alcance desconocido'],
    'un elemento que no existe' => ["spa,etiquetas,spa-99,correcto,Ana,2026-10-26,\n", 'no existe para el alcance'],
    'una frase de prueba con alcance cita' => ["spa,cita,spa-1,correcto,Ana,2026-10-26,\n", 'no existe para el alcance'],
    'un elemento de otro idioma' => ["spa,etiquetas,eng-1,correcto,Ana,2026-10-26,\n", 'no es del idioma'],
    'un veredicto desconocido' => ["spa,etiquetas,spa-1,ok,Ana,2026-10-26,\n", 'veredicto desconocido'],
    'un revisor vacío' => ["spa,etiquetas,spa-1,correcto,,2026-10-26,\n", 'falta el revisor'],
    'una fecha imposible' => ["spa,etiquetas,spa-1,correcto,Ana,2026-13-01,\n", 'no es AAAA-MM-DD'],
    'el 29 de febrero de un año que no es bisiesto' => ["spa,etiquetas,spa-1,correcto,Ana,2026-02-29,\n", 'no es AAAA-MM-DD'],
    'corregir sin nota' => ["spa,etiquetas,spa-1,corregir,Ana,2026-10-26,\n", 'la nota es obligatoria'],
    'dudoso sin nota' => ["spa,etiquetas,spa-1,dudoso,Ana,2026-10-26,\n", 'la nota es obligatoria'],
    'dos filas del mismo revisor para lo mismo' => ["spa,etiquetas,spa-1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-1,correcto,Ana,2026-10-27,\n", 'ya hay una fila de'],
    'una fila con menos columnas' => ["spa,etiquetas,spa-1,correcto\n", 'tiene 4 columnas'],
];
foreach ($filasMalas as $nombre => [$filas, $mensaje]) {
    $pruebas["comprobar-revisiones rechaza $nombre"] = function () use ($filas, $mensaje): void {
        rechaza(correrComprobarRevisiones($filas), $mensaje);
    };
}
$pruebas['comprobar-revisiones acepta que dos revisores revisen lo mismo'] = function (): void {
    pasa(correrComprobarRevisiones("spa,etiquetas,spa-1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-1,correcto,Bob,2026-10-26,\n"), '2 fila(s)');
};
$pruebas['comprobar-revisiones rechaza una cabecera incorrecta'] = function (): void {
    rechaza(correrComprobarRevisiones("spa,etiquetas,spa-1,correcto,Ana,2026-10-26,\n", 'idioma,alcance,elemento'), 'Cabecera incorrecta');
};

// Los documentos repiten datos y reglas del código: que no se desalineen sin que nada falle.
$pruebas['CRITERIOS.md: la tabla de idiomas coincide con datos/idiomas.json'] = function (): void {
    $doc = (string) file_get_contents(RAIZ . '/docs/CRITERIOS.md');
    preg_match_all('/`([a-z]{3})` · `([a-z]{2})` \| ([^|]+?) \|/u', $doc . ' |', $m, PREG_SET_ORDER);
    $enDoc = [];
    foreach ($m as [, $c3, $c2, $nombre]) {
        $enDoc[$c3] = [$c2, trim($nombre)];
    }
    // La última columna de cada fila cierra con « |» y no con « | »: se lee aparte.
    preg_match_all('/`([a-z]{3})` · `([a-z]{2})` \| ([^|\n]+?)\s*\|?\s*$/mu', $doc, $m2, PREG_SET_ORDER);
    foreach ($m2 as [, $c3, $c2, $nombre]) {
        $enDoc[$c3] = [$c2, trim($nombre)];
    }
    $enDatos = [];
    foreach (leerJson(RAIZ . '/datos/estaticos/idiomas.json')['idiomas'] as $i) {
        $enDatos[$i['codigo']] = [$i['codigo2'], $i['nombre']];
    }
    ksort($enDoc);
    ksort($enDatos);
    igual($enDatos, $enDoc, 'la tabla de idiomas de CRITERIOS.md no coincide con datos/idiomas.json');
};
$pruebas['CRITERIOS.md: las 17 categorías UPOS figuran en la tabla'] = function (): void {
    $doc = (string) file_get_contents(RAIZ . '/docs/CRITERIOS.md');
    $paleta = leerJson(RAIZ . '/datos/estaticos/paleta.json');
    foreach (array_column($paleta['categorias'], 'codigo') as $codigo) {
        verdadero(str_contains($doc, "`$codigo`"), "CRITERIOS.md no menciona la categoría $codigo");
    }
};
$pruebas['CRITERIOS.md: el largo de 6 a 20 palabras es el del validador'] = function (): void {
    $codigo = (string) file_get_contents(RAIZ . '/src/citas/reglas.php');
    preg_match('/const MINIMO_DE_PALABRAS = (\d+);/', $codigo, $min);
    preg_match('/const MAXIMO_DE_PALABRAS = (\d+);/', $codigo, $max);
    verdadero(isset($min[1], $max[1]), 'no se encuentran MINIMO_DE_PALABRAS y MAXIMO_DE_PALABRAS');
    $doc = (string) file_get_contents(RAIZ . '/docs/CRITERIOS.md');
    verdadero(str_contains($doc, "De {$min[1]} a {$max[1]} palabras"), 'el resumen de CRITERIOS.md no dice «De N a M palabras» con los valores del validador');
    verdadero(str_contains($doc, "entre {$min[1]} y {$max[1]} palabras"), 'las reglas de CRITERIOS.md no dicen «entre N y M palabras» con los valores del validador');
};
$pruebas['CRITERIOS.md: el año de corte de los derechos es el que calcula el validador'] = function (): void {
    $doc = (string) file_get_contents(RAIZ . '/docs/CRITERIOS.md');
    $limite = ultimoAnioDeFallecimiento(); // con «hoy» fijado en las pruebas
    $anio = substr(HOY_EN_PRUEBAS, 0, 4);
    verdadero(str_contains($doc, "hasta $limite (en $anio"), "CRITERIOS.md no dice «hasta $limite (en {$anio}…»");
    verdadero(str_contains($doc, 'año de hoy menos 101'), 'CRITERIOS.md no explica que el límite es el año de hoy menos 101');
};

$pruebas['GUIA-REVISION.md: las filas de ejemplo del CSV pasan el validador del registro'] = function (): void {
    $guia = (string) file_get_contents(RAIZ . '/docs/GUIA-REVISION.md');
    verdadero(preg_match('/```csv\n(.+?)```/s', $guia, $m) === 1, 'no encuentra el bloque csv de la guía');
    $filas = preg_replace('/^[ \t]+/m', '', $m[1]);
    pasa(correrComprobarRevisiones((string) $filas), '2 fila(s)');
};

// Paleta, sobre una copia.
$cambiosDePaleta = [
    'un color con poco contraste' => [static function (array &$p): void {
        foreach ($p['categorias'] as &$c) {
            if ($c['codigo'] === 'NOUN') {
                $c['claro'] = '#9ec5e8';
            }
        }
    }, 'contraste'],
    'dos categorías con el mismo color' => [static function (array &$p): void {
        $adv = array_values(array_filter($p['categorias'], static fn (array $c): bool => $c['codigo'] === 'ADV'))[0]['claro'];
        foreach ($p['categorias'] as &$c) {
            if ($c['codigo'] === 'ADJ') {
                $c['claro'] = $adv;
            }
        }
    }, 'se parecen demasiado a simple vista'],
    'dos categorías con colores casi iguales, pero no idénticos' => [static function (array &$p): void {
        foreach ($p['categorias'] as &$c) {
            if ($c['codigo'] === 'ADJ') {
                $c['claro'] = '#667b1c'; // ADV es #4f7b1c: ΔE de unas unidades, lejos de los 18 exigidos
            }
        }
    }, 'se parecen demasiado a simple vista'],
    'dos grupos con la misma marca' => [static function (array &$p): void {
        $p['grupos']['verbal']['marca'] = $p['grupos']['nominal']['marca'];
    }, 'comparten la marca'],
    'una categoría que falta' => [static function (array &$p): void {
        $p['categorias'] = array_values(array_filter($p['categorias'], static fn (array $c): bool => $c['codigo'] !== 'X'));
    }, 'no son las 17 de UPOS'],
    'un color mal escrito' => [static function (array &$p): void {
        $p['categorias'][0]['oscuro'] = 'azul';
    }, 'no es #rrggbb'],
    'un grupo que no existe' => [static function (array &$p): void {
        $p['categorias'][0]['grupo'] = 'inventado';
    }, 'grupo desconocido'],
];
foreach ($cambiosDePaleta as $nombre => [$cambio, $mensaje]) {
    $pruebas["comprobar-paleta rechaza $nombre"] = function () use ($cambio, $mensaje): void {
        $dir = proyecto();
        $paleta = leerJson($dir . '/datos/estaticos/paleta.json');
        $cambio($paleta);
        escribirJson($dir . '/datos/estaticos/paleta.json', $paleta);
        rechaza(correr($dir . '/bin/comprobar-paleta.php'), $mensaje);
    };
}

// Prototipo, sobre una copia.
$pruebas['prototipo rechaza una palabra etiquetada que no está en el texto'] = function (): void {
    romperFrase('prototipo.php', static function (array $f): array {
        $f['palabras'][1][0] = 'gato';
        return $f;
    }, 'no aparece en el texto');
};
$pruebas['prototipo rechaza texto sin etiquetar'] = function (): void {
    romperFrase('prototipo.php', static function (array $f): array {
        $f['texto'] = 'El gran perro pequeño lee despacio un libro rojo.';
        return $f;
    }, 'texto sin etiquetar');
};
$pruebas['prototipo rechaza una categoría desconocida'] = function (): void {
    romperFrase('prototipo.php', static function (array $f): array {
        $f['palabras'][1][1] = 'FOO';
        return $f;
    }, 'categoría desconocida');
};
$pruebas['prototipo --comprobar falla si el HTML guardado no está al día'] = function (): void {
    $dir = proyecto();
    file_put_contents($dir . '/generado/prototipo.html', 'x', FILE_APPEND);
    rechaza(correr($dir . '/bin/prototipo.php', ['--comprobar']), 'no está al día');
    pasa(correr($dir . '/bin/prototipo.php'), 'Escrito');
    pasa(correr($dir . '/bin/prototipo.php', ['--comprobar']), 'al día');
};

// Generador, sobre una copia.
$pruebas['render --comprobar falla si un archivo cambia o sobra, y pasa tras regenerar'] = function (): void {
    $dir = proyecto();
    file_put_contents($dir . '/generado/piezas/ejemplos/spa-1.correo.html', 'x', FILE_APPEND);
    file_put_contents($dir . '/generado/piezas/ejemplos/suelto.html', 'x');
    $r = correr($dir . '/bin/render.php', ['--comprobar']);
    rechaza($r, 'spa-1.correo.html no está al día');
    verdadero(str_contains($r[1], 'suelto.html sobra'), 'no avisa del archivo sobrante: ' . $r[1]);
    pasa(correr($dir . '/bin/render.php'), 'Escritos');
    verdadero(!is_file($dir . '/generado/piezas/ejemplos/suelto.html'), 'no borró el archivo sobrante');
    pasa(correr($dir . '/bin/render.php', ['--comprobar']), 'al día');
};
$pruebas['render: el fragmento del correo no lleva estilos ni clases, enlaces, imágenes ni scripts'] = function (): void {
    $archivos = glob(RAIZ . '/generado/piezas/*/*.correo.html') ?: [];
    verdadero(count($archivos) >= 6, 'debía haber al menos 6 fragmentos de correo');
    foreach ($archivos as $ruta) {
        $html = (string) file_get_contents($ruta);
        foreach (['<style', 'class=', 'http', '<script', '<img', 'url('] as $prohibido) {
            verdadero(!str_contains($html, $prohibido), basename($ruta) . ' lleva ' . $prohibido);
        }
        verdadero(str_contains($html, 'style="'), basename($ruta) . ' no lleva estilos en línea');
    }
};
$pruebas['render rechaza una palabra etiquetada que no está en el texto'] = function (): void {
    romperFrase('render.php', static function (array $f): array {
        $f['palabras'][1][0] = 'gato';
        return $f;
    }, 'no aparece en el texto');
};
$pruebas['render: los fragmentos del sitio llevan lang y la categoría de cada palabra'] = function (): void {
    $html = (string) file_get_contents(RAIZ . '/generado/piezas/ejemplos/spa-1.sitio.html');
    verdadero(str_contains($html, 'lang="es"'), 'falta lang="es"');
    verdadero(str_contains($html, 'data-c="NOUN"') && str_contains($html, 'data-c="VERB"'), 'faltan las categorías');
    verdadero(str_contains($html, 'Frase de prueba; no es una cita.'), 'falta el aviso de que no es una cita');
};

// «Adivina la categoría»: lo que se puede comprobar sin un navegador. El comportamiento (pulsar, teclado, leyenda
// que se llena) se probó a mano en Chromium; ver README.md.
function fragmentoDeJuego(string $id = 'spa-2'): string
{
    return (string) file_get_contents(RAIZ . "/generado/piezas/ejemplos/$id.juego.html");
}

$pruebas['juego: hay una palabra .jw por cada palabra etiquetada (sin la puntuación) y una entrada de leyenda por categoría'] = function (): void {
    $ejemplos = leerJson(RAIZ . '/datos/estaticos/ejemplos.json');
    $n = 0;
    foreach ($ejemplos['ejemplos'] as $e) {
        foreach ($e['frases'] as $f) {
            $html = fragmentoDeJuego($f['id']);
            $palabras = array_filter($f['palabras'], static fn (array $p): bool => $p[1] !== 'PUNCT');
            $categorias = array_unique(array_column($palabras, 1));
            igual(count($palabras), substr_count($html, 'class="w jw"'));
            igual(count($categorias), substr_count($html, '<li data-c="'));
            igual(count($categorias), substr_count($html, 'class="w jm"'));
            $n++;
        }
    }
    verdadero($n >= 6, 'debía probar al menos 6 frases');
};
$pruebas['juego: sin JavaScript no se oculta nada (la ayuda y los controles esperan al script; nada finge ser un botón)'] = function (): void {
    $html = fragmentoDeJuego();
    verdadero(str_contains($html, 'class="jayuda" lang="es" hidden'), 'la ayuda debe llevar hidden hasta que haya script');
    verdadero(str_contains($html, 'class="jbar" lang="es" hidden'), 'los controles deben llevar hidden hasta que haya script');
    foreach (['aria-pressed', 'role="button"', 'tabindex', 'aria-label', 'class="citas-pos citas-pos-juego js'] as $prohibido) {
        verdadero(!str_contains($html, $prohibido), "el HTML estático no debe llevar $prohibido: lo pone el script");
    }
    verdadero(!preg_match('/<li[^>]*\shidden/', $html), 'la leyenda debe verse completa sin script');
};
$pruebas['juego: no regala la respuesta con un title, y la categoría de cada palabra va en data-nombre'] = function (): void {
    $html = fragmentoDeJuego();
    verdadero(!str_contains($html, 'title='), 'un title dejaría ver la categoría antes de descubrirla');
    verdadero(preg_match('/data-c="VERB"[^>]*data-nombre="verbo"/', $html) === 1, 'falta data-nombre="verbo" en la palabra de categoría VERB');
};
$pruebas['juego: la ayuda, la leyenda y los controles van en español y la frase en su idioma'] = function (): void {
    foreach (['spa-2' => 'es', 'eng-2' => 'en', 'deu-2' => 'de'] as $id => $lang) {
        $html = fragmentoDeJuego($id);
        verdadero(str_contains($html, "<figure class=\"citas-pos citas-pos-juego\" lang=\"$lang\">"), "$id: el fragmento debe llevar lang=\"$lang\"");
        foreach (['class="jayuda" lang="es"', 'class="jleyenda" lang="es"', 'class="jbar" lang="es"'] as $parte) {
            verdadero(str_contains($html, $parte), "$id: falta $parte");
        }
    }
};
$pruebas['juego: salida/ lleva la hoja y el script, iguales a las fuentes de juego/, y el demo no carga nada externo'] = function (): void {
    igual(file_get_contents(RAIZ . '/web/juego.css'), file_get_contents(RAIZ . '/generado/piezas/citas-pos-juego.css'));
    igual(file_get_contents(RAIZ . '/web/juego.js'), file_get_contents(RAIZ . '/generado/piezas/citas-pos-juego.js'));
    $demo = (string) file_get_contents(RAIZ . '/generado/piezas/demo-juego.html');
    foreach (['src=', 'href=', 'http', '@import', 'url('] as $externo) {
        verdadero(!str_contains($demo, $externo), "el demo no debe llevar $externo");
    }
    verdadero(substr_count($demo, '<figure class="citas-pos citas-pos-juego"') >= 6, 'el demo debe traer todas las frases');
};
$pruebas['juego: el JavaScript es válido (si hay node)'] = function (): void {
    exec('command -v node 2>/dev/null', $salida, $codigo);
    if ($codigo !== 0) {
        return;
    }
    $r = correr_node(RAIZ . '/web/juego.js');
    verdadero($r[0] === 0, 'node --check falló: ' . $r[1]);
};
$pruebas['render rechaza un juego.js que cierre el script del demo'] = function (): void {
    $dir = proyecto();
    file_put_contents($dir . '/web/juego.js', "\n// </script>\n", FILE_APPEND);
    rechaza(correr($dir . '/bin/render.php'), 'no puede contener');
};

// La puerta de revisión: una cita real solo sale con su texto y sus etiquetas aprobados.
/** @return array{string, array<string, mixed>} */
function proyectoConCita(): array
{
    $dir = proyecto();
    $c = leerJson($dir . '/datos/dinamicos/citas.json');
    $c['citas'][] = verificada('spa-v1', ['texto' => "Una frase de prueba con\nseis palabras", 'etiquetas' => ETIQUETAS_DE_PRUEBA]);
    escribirJson($dir . '/datos/dinamicos/citas.json', $c);
    return [$dir, $c];
}

$casosDePuerta = [
    'sin ninguna revisión' => ['', false],
    'con solo la revisión del texto' => ["spa,cita,spa-v1,correcto,Ana,2026-10-26,\n", false],
    'con solo la revisión de las etiquetas' => ["spa,etiquetas,spa-v1,correcto,Ana,2026-10-26,\n", false],
    'con una revisión dudosa en el texto' => ["spa,cita,spa-v1,dudoso,Ana,2026-10-26,duda\nspa,etiquetas,spa-v1,correcto,Ana,2026-10-26,\n", false],
    'con una revisión «corregir» en las etiquetas' => ["spa,cita,spa-v1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-v1,corregir,Ana,2026-10-26,cambiar algo\n", false],
    'con el «correcto» de un revisor y el «corregir» de otro sobre el mismo texto' => ["spa,cita,spa-v1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-v1,correcto,Ana,2026-10-26,\nspa,cita,spa-v1,corregir,Bob,2026-10-27,la tilde no coincide con la edición\n", false],
    'con el «correcto» de un revisor y el «dudoso» de otro sobre las etiquetas' => ["spa,cita,spa-v1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-v1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-v1,dudoso,Bob,2026-10-27,¿«se» es PRON?\n", false],
    'con las dos aprobadas como correctas' => ["spa,cita,spa-v1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-v1,correcto,Ana,2026-10-26,\n", true],
    'con las dos aprobadas, una de ellas ya corregida' => ["spa,cita,spa-v1,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-v1,corregido,Ana,2026-10-26,\n", true],
];
foreach ($casosDePuerta as $nombre => [$filas, $sale]) {
    $pruebas["render " . ($sale ? 'genera' : 'no genera') . " una cita verificada $nombre"] = function () use ($filas, $sale): void {
        [$dir] = proyectoConCita();
        file_put_contents($dir . '/datos/dinamicos/revisiones.csv', $filas, FILE_APPEND);
        $r = correr($dir . '/bin/render.php');
        pasa($r);
        $hay = is_file($dir . '/generado/piezas/citas/spa-v1.sitio.html') && is_file($dir . '/generado/piezas/citas/spa-v1.correo.html') && is_file($dir . '/generado/piezas/citas/spa-v1.juego.html');
        if ($sale) {
            verdadero($hay, 'debía generar la cita y no lo hizo: ' . $r[1]);
            $sitio = (string) file_get_contents($dir . '/generado/piezas/citas/spa-v1.sitio.html');
            verdadero(str_contains($sitio, '— Autora de Prueba, <i>Obra de Prueba</i>'), 'falta el autor y la obra: ' . $sitio);
            verdadero(str_contains($sitio, '<br>'), 'el salto de verso no pasó a <br>');
            verdadero(!str_contains($r[1], 'falta su revisión'), 'no debía avisar de revisión pendiente');
        } else {
            verdadero(!$hay, 'generó una cita sin revisión completa');
            verdadero(str_contains($r[1], 'falta su revisión en datos/dinamicos/revisiones.csv: spa-v1'), 'no avisó de la revisión pendiente: ' . $r[1]);
        }
    };
}
$pruebas['render no genera una cita sin verificar aunque tenga todas las revisiones'] = function (): void {
    $dir = proyecto();
    $c = leerJson($dir . '/datos/dinamicos/citas.json');
    $c['citas'][] = cita('spa-s9', ['texto' => 'Una frase de prueba con seis palabras', 'etiquetas' => ETIQUETAS_DE_PRUEBA]);
    escribirJson($dir . '/datos/dinamicos/citas.json', $c);
    file_put_contents($dir . '/datos/dinamicos/revisiones.csv', "spa,cita,spa-s9,correcto,Ana,2026-10-26,\nspa,etiquetas,spa-s9,correcto,Ana,2026-10-26,\n", FILE_APPEND);
    pasa(correr($dir . '/bin/render.php'));
    verdadero(!is_file($dir . '/generado/piezas/citas/spa-s9.sitio.html'), 'generó una cita que no está verificada');
    verdadero(!is_file($dir . '/generado/piezas/citas/spa-s9.juego.html'), 'generó el juego de una cita que no está verificada');
};

// --- render.php --interruptores: solo los canales que el interruptor pos.citas tiene encendidos -----------------


/**
 * Una carpeta de interruptores de prueba: el código y el catálogo copiados, con el estado que se pida.
 *
 * @param array<string, bool> $estado
 */
function interruptoresDePrueba(array $estado): string
{
    $dir = temporal() . '/interruptores';
    mkdir($dir . '/src', 0775, true);
    mkdir($dir . '/var', 0775, true);
    $origen = RAIZ . '/../interruptores';
    copy($origen . '/catalogo.json', $dir . '/catalogo.json');
    foreach (['Interruptores.php', 'Excepciones.php', 'RegistroJsonl.php'] as $archivo) {
        copy($origen . '/src/' . $archivo, $dir . '/src/' . $archivo);
    }
    file_put_contents($dir . '/var/estado.json', json_encode($estado));
    return $dir;
}

/** @return list<string> rutas relativas de todos los archivos bajo $dir, ordenadas */
function archivosBajo(string $dir): array
{
    if (!is_dir($dir)) {
        return [];
    }
    $r = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isFile()) {
            $r[] = substr($f->getPathname(), strlen($dir) + 1);
        }
    }
    sort($r);
    return $r;
}

$pruebas['render --interruptores: solo escribe los canales encendidos'] = function (): void {
    $int = interruptoresDePrueba(['pos.citas' => true, 'pos.citas:sitio' => true]);
    $out = temporal() . '/generado/piezas';
    pasa(correr(RAIZ . '/bin/render.php', ['--interruptores=' . $int, '--destino=' . $out]), 'canales: sitio');
    $archivos = archivosBajo($out);
    verdadero($archivos !== [], 'tenía que escribir las piezas del sitio');
    foreach ($archivos as $a) {
        verdadero($a === 'citas-pos.css' || str_ends_with($a, '.sitio.html'), "«{$a}» no es del sitio");
    }
};

$pruebas['render --interruptores: el juego se lleva sus archivos y la hoja del sitio'] = function (): void {
    $int = interruptoresDePrueba(['pos.citas' => true, 'pos.citas:juego' => true]);
    $out = temporal() . '/generado/piezas';
    pasa(correr(RAIZ . '/bin/render.php', ['--interruptores=' . $int, '--destino=' . $out]), 'canales: juego');
    $archivos = archivosBajo($out);
    foreach (['citas-pos.css', 'citas-pos-juego.css', 'citas-pos-juego.js', 'demo-juego.html'] as $esperado) {
        verdadero(in_array($esperado, $archivos, true), "falta $esperado");
    }
    foreach ($archivos as $a) {
        verdadero(!str_ends_with($a, '.correo.html') && !str_ends_with($a, '.sitio.html'), "«{$a}» no es del juego");
    }
};

$pruebas['render --interruptores: con el interruptor de fábrica (pos.citas apagada) no sale nada'] = function (): void {
    $int = interruptoresDePrueba([]);
    $out = temporal() . '/generado/piezas';
    pasa(correr(RAIZ . '/bin/render.php', ['--interruptores=' . $int, '--destino=' . $out]), 'ninguno');
    igual([], archivosBajo($out));
};

$pruebas['render --interruptores: lo que quedó de un canal ya apagado se quita'] = function (): void {
    $out = temporal() . '/generado/piezas';
    $dosCanales = interruptoresDePrueba(['pos.citas' => true, 'pos.citas:sitio' => true, 'pos.citas:correo' => true]);
    pasa(correr(RAIZ . '/bin/render.php', ['--interruptores=' . $dosCanales, '--destino=' . $out]));
    verdadero(count(array_filter(archivosBajo($out), fn (string $a): bool => str_ends_with($a, '.correo.html'))) > 0, 'primero tenía que haber correo');
    $soloSitio = interruptoresDePrueba(['pos.citas' => true, 'pos.citas:sitio' => true]);
    pasa(correr(RAIZ . '/bin/render.php', ['--interruptores=' . $soloSitio, '--destino=' . $out]));
    igual([], array_values(array_filter(archivosBajo($out), fn (string $a): bool => str_ends_with($a, '.correo.html'))));
};

$pruebas['render --interruptores exige otra carpeta de salida y no toca salida/'] = function (): void {
    $dir = proyecto();
    $antes = archivosBajo($dir . '/generado/piezas');
    $int = interruptoresDePrueba(['pos.citas' => true]);
    [$codigo, $texto] = correr($dir . '/bin/render.php', ['--interruptores=' . $int]);
    igual(2, $codigo);
    verdadero(str_contains($texto, '--destino'), 'no dice que falta --destino: ' . $texto);
    [$codigo] = correr($dir . '/bin/render.php', ['--interruptores=' . $int, '--destino=' . $dir . '/generado/piezas']);
    igual(2, $codigo);
    igual($antes, archivosBajo($dir . '/generado/piezas'));
};

$pruebas['render --interruptores no se combina con --comprobar ni con --destino en --comprobar'] = function (): void {
    $int = interruptoresDePrueba([]);
    [$codigo, $texto] = correr(RAIZ . '/bin/render.php', ['--comprobar', '--interruptores=' . $int, '--destino=' . temporal()]);
    igual(2, $codigo);
    verdadero(str_contains($texto, '--comprobar'), $texto);
    [$codigo] = correr(RAIZ . '/bin/render.php', ['--comprobar', '--destino=' . temporal()]);
    igual(2, $codigo);
};

$pruebas['render --interruptores: un interruptor que no se puede leer corta antes de escribir'] = function (): void {
    $out = temporal() . '/generado/piezas';
    [$codigo, $texto] = correr(RAIZ . '/bin/render.php', ['--interruptores=/no/existe', '--destino=' . $out]);
    igual(2, $codigo);
    verdadero(str_contains($texto, 'interruptores'), $texto);
    verdadero(!is_dir($out), 'no tenía que crear la salida');
};

$pruebas['filtrarPorCanales: un archivo que no es de ningún canal es un error'] = function (): void {
    $lanzo = false;
    try {
        filtrarPorCanales(['nuevo-tipo.txt' => 'x'], ['sitio']);
    } catch (RuntimeException $e) {
        $lanzo = str_contains($e->getMessage(), 'ningún canal');
    }
    verdadero($lanzo, 'tenía que lanzar RuntimeException');
    igual(['a.sitio.html' => '1', 'citas-pos.css' => '2'], filtrarPorCanales(['a.sitio.html' => '1', 'b.correo.html' => '3', 'citas-pos.css' => '2'], ['sitio']));
};

// --- revisor automático y descarga de fuentes ------------------------------------------------------------------------

/**
 * Una copia del proyecto con estas citas y estos extractos (ruta bajo datos/ => contenido).
 *
 * @param list<array<string, mixed>> $citas
 * @param array<string, string> $extractos
 */
function proyectoConCitas(array $citas, array $extractos = []): string
{
    $dir = proyecto();
    escribirJson($dir . '/datos/dinamicos/citas.json', ['citas' => $citas]);
    foreach ($extractos as $ruta => $contenido) {
        @mkdir(dirname($dir . '/datos/dinamicos/' . $ruta), 0775, true);
        file_put_contents($dir . '/datos/dinamicos/' . $ruta, $contenido);
    }
    return $dir;
}

/** @return array<string, string|bool> */
function fuenteConExtracto(string $sitio, string $extracto): array
{
    return fuente($sitio) + ['extracto' => $extracto];
}

const TEXTO_DE_PRUEBA = 'Una frase de prueba con seis palabras';

/** @return array<string, mixed> una cita verificada con dos extractos de sitios distintos */
function citaConExtractos(array $cambios = []): array
{
    return verificada('spa-t1', array_merge([
        'fuentes' => [fuenteConExtracto('a.org', 'extractos/a.txt'), fuenteConExtracto('b.org', 'extractos/b.txt')],
    ], $cambios));
}

const EXTRACTOS_BUENOS = ['extractos/a.txt' => "Prólogo.\nUna frase de prueba\ncon seis   palabras\nFin.", 'extractos/b.txt' => 'Otro libro: Una frase de prueba con seis palabras. Fin.'];

$pruebas['revisar-auto: sin citas verificadas no hace nada, y --comprobar sale con 0'] = function (): void {
    pasa(correr(RAIZ . '/bin/revisar-auto.php'), 'no tiene nada que poner');
    pasa(correr(RAIZ . '/bin/revisar-auto.php', ['--comprobar']), 'no tiene nada que poner');
};

$pruebas['revisar-auto: dos extractos de sitios distintos con el texto exacto dan «correcto», y el registro sigue válido'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos()], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php'), 'PONER');
    igual(1, count(leerRevisiones($dir . '/datos/dinamicos/revisiones.csv')['filas']) + 1); // en seco no escribió nada
    rechaza(correr($dir . '/bin/revisar-auto.php', ['--comprobar']), 'por poner o cambiar');
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), '1 fila(s) escrita(s)');
    $filas = leerRevisiones($dir . '/datos/dinamicos/revisiones.csv')['filas'];
    igual(['spa', 'cita', 'spa-t1', 'correcto', 'auto:revisar-auto', HOY_EN_PRUEBAS], array_slice($filas[0][1], 0, 6));
    pasa(correr($dir . '/bin/comprobar-revisiones.php'), 'Registro correcto');
    pasa(correr($dir . '/bin/revisar-auto.php', ['--comprobar']), 'no tiene nada que poner');
    verdadero(isset(elementosAprobados($dir . '/datos/dinamicos/revisiones.csv')['spa|cita|spa-t1']), 'el «correcto» automático tenía que aprobar la cita');
};

foreach ([
    'un extracto sin el texto exacto' => [['extractos/a.txt' => 'Una frase de prueba con seis palabras', 'extractos/b.txt' => 'Una frase de prueba, con seis palabras'], 'no contiene el texto exacto'],
    'un extracto que falta' => [['extractos/a.txt' => 'Una frase de prueba con seis palabras'], 'no tiene un extracto guardado'],
] as $nombre => [$extractos, $motivo]) {
    $pruebas["revisar-auto: $nombre da «dudoso»"] = function () use ($extractos, $motivo): void {
        $dir = proyectoConCitas([citaConExtractos()], $extractos);
        pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), $motivo);
        igual('dudoso', leerRevisiones($dir . '/datos/dinamicos/revisiones.csv')['filas'][0][1][3]);
        verdadero(!isset(elementosAprobados($dir . '/datos/dinamicos/revisiones.csv')['spa|cita|spa-t1']), 'un «dudoso» no aprueba');
    };
}

$pruebas['revisar-auto: dos extractos del mismo sitio cuentan como uno'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos(['fuentes' => [fuenteConExtracto('a.org', 'extractos/a.txt'), fuenteConExtracto('www.a.org', 'extractos/b.txt')]])], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php'), 'hay 1');
};

$pruebas['revisar-auto: un extracto fuera de datos/dinamicos/ no se lee'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos(['fuentes' => [fuenteConExtracto('a.org', '../fuera.txt'), fuenteConExtracto('b.org', 'extractos/b.txt')]])], EXTRACTOS_BUENOS);
    file_put_contents($dir . '/datos/fuera.txt', TEXTO_DE_PRUEBA); // fuera de datos/dinamicos/: no se puede leer aunque exista
    pasa(correr($dir . '/bin/revisar-auto.php'), 'la fuente 1 no tiene un extracto guardado');
};

$pruebas['revisar-auto: no toca un elemento que una persona dejó en «corregir» ni su fila'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos()], EXTRACTOS_BUENOS);
    $antes = "idioma,alcance,elemento,veredicto,revisor,fecha,nota\nspa,cita,spa-t1,corregir,Ana,2026-11-01,Falta una coma\n";
    file_put_contents($dir . '/datos/dinamicos/revisiones.csv', $antes);
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), 'BLOQUEADA');
    igual($antes, file_get_contents($dir . '/datos/dinamicos/revisiones.csv'));
};

$pruebas['revisar-auto: cambia su fila en lugar de repetirla y deja intactas las de otros'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos()], EXTRACTOS_BUENOS);
    file_put_contents($dir . '/datos/dinamicos/revisiones.csv', "idioma,alcance,elemento,veredicto,revisor,fecha,nota\nspa,cita,spa-t1,correcto,Ana,2026-11-01,\nspa,cita,spa-t1,dudoso,auto:revisar-auto,2026-11-02,vieja\n");
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), 'CAMBIAR');
    $filas = leerRevisiones($dir . '/datos/dinamicos/revisiones.csv')['filas'];
    igual(2, count($filas));
    igual('Ana', $filas[0][1][4]);
    igual(['correcto', 'auto:revisar-auto', HOY_EN_PRUEBAS], [$filas[1][1][3], $filas[1][1][4], $filas[1][1][5]]);
    pasa(correr($dir . '/bin/comprobar-revisiones.php'), 'Registro correcto');
};

/** @param array<string, list<array{string, string}>> $etiquetas */
function segundoEtiquetador(array $etiquetas): string
{
    $ruta = temporal() . '/segundo.json';
    escribirJson($ruta, ['herramienta' => 'Stanza de prueba', 'etiquetas' => $etiquetas]);
    return $ruta;
}

$pruebas['revisar-auto: etiquetas iguales a las del segundo etiquetador dan «correcto» y dejan la herramienta en la nota'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos(['etiquetas' => ETIQUETAS_DE_PRUEBA])], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir', '--segundo=' . segundoEtiquetador(['spa-t1' => ETIQUETAS_DE_PRUEBA])]), '2 fila(s)');
    $filas = array_column(array_map(static fn (array $p): array => $p[1], leerRevisiones($dir . '/datos/dinamicos/revisiones.csv')['filas']), null, 1);
    igual('correcto', $filas['etiquetas'][3]);
    verdadero(str_contains($filas['etiquetas'][6], '100.0 % de acuerdo con Stanza de prueba'), $filas['etiquetas'][6]);
    pasa(correr($dir . '/bin/comprobar-revisiones.php'), 'Registro correcto');
};

$pruebas['revisar-auto: etiquetas que discrepan por debajo del mínimo dan «dudoso» y nombran las palabras'] = function (): void {
    $otras = ETIQUETAS_DE_PRUEBA;
    $otras[1][1] = 'VERB';
    $otras[3][1] = 'ADJ';
    $dir = proyectoConCitas([citaConExtractos(['etiquetas' => ETIQUETAS_DE_PRUEBA])], EXTRACTOS_BUENOS);
    $salida = correr($dir . '/bin/revisar-auto.php', ['--segundo=' . segundoEtiquetador(['spa-t1' => $otras])]);
    pasa($salida, 'dudoso. 71.4 % de acuerdo');
    verdadero(str_contains($salida[1], 'frase (NOUN / VERB)'), $salida[1]);
    pasa(correr($dir . '/bin/revisar-auto.php', ['--min-acuerdo=70', '--segundo=' . segundoEtiquetador(['spa-t1' => $otras])]), 'etiquetas): correcto');
};

$pruebas['revisar-auto: sin segundo etiquetador no pone fila de etiquetas y lo avisa'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos(['etiquetas' => ETIQUETAS_DE_PRUEBA])], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), 'SIN COMPARAR');
    igual(1, count(leerRevisiones($dir . '/datos/dinamicos/revisiones.csv')['filas']));
};

$pruebas['revisar-auto: etiquetas que no reconstruyen el texto dan «dudoso» aunque no haya segundo etiquetador'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos(['etiquetas' => [['Otra', 'DET'], ['cosa', 'NOUN']]])], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php'), 'no reconstruyen el texto');
};

$pruebas['revisar-auto: rechaza argumentos desconocidos y un acuerdo mínimo fuera de 0 a 100'] = function (): void {
    rechaza(correr(RAIZ . '/bin/revisar-auto.php', ['--nada']), 'Argumento desconocido');
    rechaza(correr(RAIZ . '/bin/revisar-auto.php', ['--min-acuerdo=101']), 'inválido');
};

$pruebas['revisar-auto: un «correcto» que ya no se puede comprobar pasa a «dudoso» y deja de aprobar (sin segundo etiquetador)'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos(['etiquetas' => ETIQUETAS_DE_PRUEBA])], EXTRACTOS_BUENOS);
    $segundo = segundoEtiquetador(['spa-t1' => ETIQUETAS_DE_PRUEBA]);
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir', '--segundo=' . $segundo]), '2 fila(s)');
    verdadero(isset(elementosAprobados($dir . '/datos/dinamicos/revisiones.csv')['spa|etiquetas|spa-t1']), 'antes tenía que aprobar');
    rechaza(correr($dir . '/bin/revisar-auto.php', ['--comprobar', '--segundo=/no/existe.json']), 'OBSOLETA');
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir', '--segundo=/no/existe.json']), '1 fila(s)');
    verdadero(!isset(elementosAprobados($dir . '/datos/dinamicos/revisiones.csv')['spa|etiquetas|spa-t1']), 'ya no tenía que aprobar');
    verdadero(isset(elementosAprobados($dir . '/datos/dinamicos/revisiones.csv')['spa|cita|spa-t1']), 'la cita sigue comprobable');
    pasa(correr($dir . '/bin/revisar-auto.php', ['--comprobar', '--segundo=/no/existe.json']), 'no tiene nada que poner');
    pasa(correr($dir . '/bin/comprobar-revisiones.php'), 'Registro correcto');
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir', '--segundo=' . $segundo]), 'CAMBIAR'); // vuelve el segundo etiquetador: se recupera
    verdadero(isset(elementosAprobados($dir . '/datos/dinamicos/revisiones.csv')['spa|etiquetas|spa-t1']), 'recuperada');
};

$pruebas['revisar-auto: si la cita deja de estar verificada, su «correcto» pasa a «dudoso»'] = function (): void {
    $dir = proyectoConCitas([citaConExtractos()], EXTRACTOS_BUENOS);
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), '1 fila(s)');
    escribirJson($dir . '/datos/dinamicos/citas.json', ['citas' => [citaConExtractos(['estado' => 'sin-verificar'])]]);
    pasa(correr($dir . '/bin/revisar-auto.php', ['--escribir']), 'OBSOLETA');
    verdadero(!isset(elementosAprobados($dir . '/datos/dinamicos/revisiones.csv')['spa|cita|spa-t1']), 'ya no tenía que aprobar');
};

$pruebas['revisar-auto: una ficha con fuentes mal formadas no rompe el script, da «dudoso»'] = function (): void {
    foreach ([['fuentes' => 'x'], ['fuentes' => ['x', ['nombre' => 'sin url']]]] as $cambios) {
        $dir = proyectoConCitas([citaConExtractos($cambios)], EXTRACTOS_BUENOS);
        $r = correr($dir . '/bin/revisar-auto.php');
        pasa($r, 'dudoso');
        verdadero(!preg_match('/Warning|Notice|Deprecated|Fatal/', $r[1]), 'avisos de PHP: ' . $r[1]);
    }
};

$pruebas['fuentes: leerCabeceras toma la última respuesta y pasa los nombres a minúsculas'] = function (): void {
    igual([200, ['retry-after' => '5']], leerCabeceras(['HTTP/1.1 301 Moved', 'Location: x', 'HTTP/1.1 200 OK', 'Retry-After: 5']));
};

$pruebas['fuentes: un 403 de Cloudflare es un bloqueo y no se reintenta; un 429, un 503 y un corte sí'] = function (): void {
    verdadero(esBloqueoAntibots(403, ['server' => 'cloudflare']), 'server: cloudflare');
    verdadero(esBloqueoAntibots(403, ['cf-ray' => 'x']), 'cf-ray');
    verdadero(esBloqueoAntibots(200, ['cf-mitigated' => 'challenge']), 'cf-mitigated');
    verdadero(!esBloqueoAntibots(403, []), 'un 403 sin pistas no es un desafío');
    igual(null, esperaAntesDeReintentar(403, [], 1, 4, 20));
    igual(null, esperaAntesDeReintentar(404, [], 1, 4, 20));
    igual(20, esperaAntesDeReintentar(0, [], 1, 4, 20));
    igual(40, esperaAntesDeReintentar(429, [], 2, 4, 20));
    igual(45, esperaAntesDeReintentar(503, ['retry-after' => '45'], 1, 4, 20));
    igual(ESPERA_MAXIMA, esperaAntesDeReintentar(429, ['retry-after' => '9999'], 1, 4, 20));
    igual(null, esperaAntesDeReintentar(429, [], 4, 4, 20));
};

$pruebas['fuentes: contieneTexto ignora saltos de línea y espacios repetidos, pero no la puntuación ni las tildes'] = function (): void {
    verdadero(contieneTexto("¿Qué es poesía?\n  dices, mientras clavas", '¿Qué es poesía? dices, mientras clavas'), 'el verso partido');
    verdadero(!contieneTexto('¿Qué es poesía? dices mientras clavas', '¿Qué es poesía? dices, mientras clavas'), 'falta una coma');
    verdadero(!contieneTexto('Que es poesia', 'Qué es poesía'), 'sin tildes');
    verdadero(!contieneTexto('algo', ''), 'un texto vacío no está en ningún sitio');
};

/**
 * Un servidor local con un guion de respuestas: $router es el código PHP del enrutador. Devuelve la url base y lo que
 * hay que llamar para pararlo.
 *
 * @return array{string, callable(): void}
 */
function servidorLocal(string $router): array
{
    $dir = temporal();
    file_put_contents($dir . '/router.php', $router);
    for ($intento = 0; $intento < 20; $intento++) {
        $puerto = random_int(20000, 60000);
        $proceso = proc_open([PHP_BINARY, '-S', "127.0.0.1:$puerto", $dir . '/router.php'], [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']], $tuberias, $dir, ['TMP_ESTADO' => $dir . '/estado']);
        for ($i = 0; $i < 50; $i++) {
            $socket = @fsockopen('127.0.0.1', $puerto, $n, $m, 0.2);
            if ($socket !== false) {
                fclose($socket);
                return ["http://127.0.0.1:$puerto", static function () use ($proceso, $tuberias): void {
                    proc_terminate($proceso);
                    fclose($tuberias[0]);
                    proc_close($proceso);
                }];
            }
            usleep(100000);
        }
        proc_terminate($proceso);
    }
    throw new RuntimeException('no arrancó el servidor local');
}

$pruebas['bajar-fuente: baja el texto, muestra su SHA-256, reintenta un 429 y busca el texto'] = function (): void {
    [$base, $parar] = servidorLocal('<?php
        if ($_SERVER["REQUEST_URI"] === "/limite") { $f = getenv("TMP_ESTADO"); if (!is_file($f)) { file_put_contents($f, "1"); http_response_code(429); header("Retry-After: 0"); exit; } }
        if ($_SERVER["REQUEST_URI"] === "/desafio") { http_response_code(403); header("cf-mitigated: challenge"); exit; }
        if ($_SERVER["REQUEST_URI"] === "/falta") { http_response_code(404); exit; }
        header("Content-Type: text/plain; charset=utf-8"); echo "Uno\nUna frase de prueba\ncon seis palabras\nTres\n";');
    try {
        $destino = temporal() . '/fuente.txt';
        $esperado = hash('sha256', "Uno\nUna frase de prueba\ncon seis palabras\nTres\n");
        $r = correr(RAIZ . '/bin/bajar-fuente.php', [$base . '/limite', "--destino=$destino", '--espera=0', '--buscar=Una frase de prueba con seis']);
        pasa($r, "sha256 $esperado");
        verdadero(str_contains($r[1], 'Intento 1: estado 429'), $r[1]);
        verdadero(str_contains($r[1], 'no aparece línea a línea'), 'la búsqueda no cruza líneas: ' . $r[1]);
        igual("Uno\nUna frase de prueba\ncon seis palabras\nTres\n", file_get_contents($destino));
        pasa(correr(RAIZ . '/bin/bajar-fuente.php', [$base . '/x', "--destino=$destino", '--buscar=Una frase de prueba']), 'línea 2: Una frase de prueba');
        $d2 = temporal() . '/no.txt';
        $bloqueo = correr(RAIZ . '/bin/bajar-fuente.php', [$base . '/desafio', "--destino=$d2"]);
        igual(2, $bloqueo[0]);
        verdadero(str_contains($bloqueo[1], 'No se esquiva') && !is_file($d2), $bloqueo[1]);
        rechaza(correr(RAIZ . '/bin/bajar-fuente.php', [$base . '/falta', "--destino=$d2", '--espera=0']), 'estado 404 tras 1 intento');
    } finally {
        $parar();
    }
};

$pruebas['bajar-fuente: rechaza una url que no es https, un destino que falta y argumentos inválidos'] = function (): void {
    rechaza(correr(RAIZ . '/bin/bajar-fuente.php', ['http://example.org/x', '--destino=/tmp/x']), 'debe ser https');
    rechaza(correr(RAIZ . '/bin/bajar-fuente.php', ['https://example.org/x']), 'Uso:');
    rechaza(correr(RAIZ . '/bin/bajar-fuente.php', ['https://example.org/x', '--destino=/tmp/x', '--intentos=0']), '--intentos debe ser');
    rechaza(correr(RAIZ . '/bin/bajar-fuente.php', ['https://example.org/x', '--destino=/tmp/x', '--otra=1']), 'Argumento desconocido');
};


$fallidas = 0;
foreach ($pruebas as $nombre => $cuerpo) {
    try {
        $cuerpo();
        echo "ok     $nombre\n";
    } catch (Throwable $error) {
        $fallidas++;
        echo "FALLO  $nombre\n       " . $error->getMessage() . "\n";
    }
}

echo count($pruebas) - $fallidas . ' de ' . count($pruebas) . " pruebas pasan.\n";
exit($fallidas === 0 ? 0 : 1);
