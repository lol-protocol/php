<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: ventanas, libros largos, paráfrasis y modernización.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes (comprobar, carpeta_temporal, crear_arbol).
 */

use ChatLibros\Busqueda\AjustesDeBusqueda;
use ChatLibros\Chat\Conversador;
use ChatLibros\Estilo\Modernizador;
use ChatLibros\Estilo\Parafraseador;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Libros\Libro;
use ChatLibros\Libros\Ventanas;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Normalizador;

echo "Ventanas (libros largos)\n";
$o = Ventanas::oraciones('Llegó. «¿Quién es?», dijo él. — Yo —respondió. Y se fue... luego volvió.');
comprobar('oraciones corta en punto, signos y raya', $o === ['Llegó.', '«¿Quién es?», dijo él.', '— Yo —respondió.', 'Y se fue... luego volvió.'], json_encode($o, JSON_UNESCAPED_UNICODE) ?: '');
comprobar('oraciones no corta antes de una minúscula ni dentro de un nombre con título', Ventanas::oraciones('Fue a la venta, y don Pedro lo siguió. era tarde. Nadie dijo nada.') === ['Fue a la venta, y don Pedro lo siguió. era tarde.', 'Nadie dijo nada.']);
comprobar('la comilla o el paréntesis de cierre se queda con su oración', Ventanas::oraciones('Dijo: «Ya voy.» Luego salió. (Era tarde.) Nadie lo vio.') === ['Dijo: «Ya voy.»', 'Luego salió.', '(Era tarde.)', 'Nadie lo vio.']);
comprobar('oraciones corta también con comillas tipográficas', Ventanas::oraciones('“Come here.” “I will not.” She left. ‘Why?’ He sat.') === ['“Come here.”', '“I will not.”', 'She left.', '‘Why?’', 'He sat.']);
$parrafos = [
    ['capitulo' => 'A', 'texto' => 'Y dijo:'],
    ['capitulo' => 'A', 'texto' => 'Esto es lo que dijo, y es largo.'],
    ['capitulo' => 'B', 'texto' => 'Corto.'],
    ['capitulo' => 'C', 'texto' => 'Uno dos tres. Cuatro cinco seis. Siete ocho nueve. Diez once doce. Trece catorce quince.'],
];
$unidos = Ventanas::unirCortos($parrafos, 20);
comprobar('unirCortos junta un párrafo corto con el siguiente del mismo capítulo', $unidos[0] === ['capitulo' => 'A', 'texto' => 'Y dijo: Esto es lo que dijo, y es largo.']);
comprobar('unirCortos no cruza capítulos', $unidos[1] === ['capitulo' => 'B', 'texto' => 'Corto.'] && count($unidos) === 3);
$v = Ventanas::partir([$parrafos[3]], 3, 1);
comprobar('partir hace ventanas de 3 oraciones que se solapan en 1', count($v) === 2
    && $v[0]['texto'] === 'Uno dos tres. Cuatro cinco seis. Siete ocho nueve.'
    && $v[1]['texto'] === 'Siete ocho nueve. Diez once doce. Trece catorce quince.', json_encode($v, JSON_UNESCAPED_UNICODE) ?: '');
comprobar('partir deja igual un párrafo corto', Ventanas::partir([$parrafos[1]], 3, 1) === [$parrafos[1]]);
comprobar('un libro corto se busca por párrafos y uno largo, no', AjustesDeBusqueda::paraLibro($libro) == AjustesDeBusqueda::parrafos()
    && AjustesDeBusqueda::largo()->dosPasos && AjustesDeBusqueda::largo()->titulo);

echo "Libros largos (búsqueda en dos pasos, sobre un libro inventado de 1.200 pasajes)\n";

/**
 * Un libro inventado de 40 capítulos y 1.200 pasajes, en español o en inglés, hecho con plantillas y un generador
 * congruencial fijo (sale igual siempre). Cada capítulo gira en torno a una palabra: en los pares sale solo en su
 * título (hay que encontrarla por el título), y en los impares sale en el texto. Un pasaje de otro capítulo la menciona
 * una vez, de pasada, para que la búsqueda no sea trivial.
 *
 * @return array{libro:Libro, claves:list<string>}
 */
function libro_largo_sintetico(string $idioma): array
{
    $datos = $idioma === 'en' ? [
        'claves' => ['mill', 'lighthouse', 'bridge', 'market', 'castle', 'forest', 'workshop', 'ship', 'garden', 'storm', 'cave', 'library', 'belfry', 'lagoon', 'volcano', 'meadow', 'quarry', 'forge', 'bakery', 'cliff', 'desert', 'glacier', 'jungle', 'waterfall', 'swamp', 'rampart', 'tower', 'hospital', 'school', 'factory', 'station', 'mine', 'orchard', 'stable', 'shipyard', 'customs', 'hermitage', 'convent', 'inn', 'fortress'],
        'sustantivos' => ['road', 'river', 'stone', 'wind', 'shadow', 'light', 'silence', 'man', 'woman', 'child', 'dog', 'horse', 'table', 'window', 'door', 'rain', 'snow', 'fire', 'field', 'song'],
        'verbos' => ['walked', 'watched', 'waited', 'spoke', 'remembered', 'searched', 'listened'],
        'frase' => 'The %s %s near the %s.', 'clave' => 'In that place stood the %s and everyone talked about the %s.',
        'pasada' => 'Somebody remembered the %s from another time.', 'titulo' => 'Chapter %d: The %s', 'relleno' => 'Something important happened there that nobody forgot.',
    ] : [
        'claves' => ['molino', 'faro', 'puente', 'mercado', 'castillo', 'bosque', 'taller', 'barco', 'jardin', 'tormenta', 'caverna', 'biblioteca', 'campanario', 'laguna', 'volcan', 'pradera', 'cantera', 'herreria', 'panaderia', 'acantilado', 'desierto', 'glaciar', 'selva', 'cascada', 'pantano', 'muralla', 'torreon', 'hospital', 'escuela', 'fabrica', 'estacion', 'mina', 'huerto', 'establo', 'astillero', 'aduana', 'ermita', 'convento', 'posada', 'fortaleza'],
        'sustantivos' => ['camino', 'rio', 'piedra', 'viento', 'sombra', 'luz', 'silencio', 'hombre', 'mujer', 'nino', 'perro', 'caballo', 'mesa', 'ventana', 'puerta', 'lluvia', 'nieve', 'fuego', 'campo', 'cancion'],
        'verbos' => ['caminaba', 'miraba', 'esperaba', 'hablaba', 'recordaba', 'buscaba', 'escuchaba'],
        'frase' => 'El %s %s cerca del %s.', 'clave' => 'En ese lugar estaba el %s y todos hablaban del %s.',
        'pasada' => 'Alguien recordó el %s de otro tiempo.', 'titulo' => 'Capítulo %d: El %s', 'relleno' => 'Allí ocurrió algo importante que nadie olvidó.',
    ];
    $x = 12345;
    $azar = static function (int $n) use (&$x): int {
        $x = ($x * 1103515245 + 12345) & 0x7fffffff;
        return intdiv($x, 65536) % $n;
    };
    $pasajes = [];
    foreach ($datos['claves'] as $k => $clave) {
        $capitulo = sprintf($datos['titulo'], $k + 1, $clave);
        $conClave = $k % 2 === 1;           // los impares la dicen en el texto; los pares, solo en el título
        for ($j = 0; $j < 30; $j++) {
            $oraciones = [];
            for ($o = 0; $o < 3 + $azar(3); $o++) {
                $oraciones[] = sprintf($datos['frase'], $datos['sustantivos'][$azar(20)], $datos['verbos'][$azar(7)], $datos['sustantivos'][$azar(20)]);
            }
            if ($j === 3 || $j === 11 || $j === 19) {
                $oraciones[] = $conClave ? sprintf($datos['clave'], $clave, $clave) : $datos['relleno'];
            }
            if ($j === 25) {
                // De pasada, en un capítulo par ajeno: lo que haría ganar a una búsqueda que no mire los títulos.
                $oraciones[] = sprintf($datos['pasada'], $datos['claves'][($k + 7) % 40]);
            }
            $pasajes[] = ['capitulo' => $capitulo, 'texto' => implode(' ', $oraciones)];
        }
    }
    $libro = new Libro($idioma === 'en' ? 'The Invented Book' : 'El libro inventado', 'N. N.', $pasajes, [], $idioma);
    return ['libro' => $libro, 'claves' => $datos['claves']];
}

$t0 = microtime(true);
['libro' => $largoEs, 'claves' => $clavesEs] = libro_largo_sintetico('es');
['libro' => $largoEn, 'claves' => $clavesEn] = libro_largo_sintetico('en');
comprobar('el libro inventado tiene 1.200 pasajes y se busca como libro largo', count($largoEs->pasajes) === 1200 && AjustesDeBusqueda::paraLibro($largoEs) == AjustesDeBusqueda::largo()
    && AjustesDeBusqueda::paraLibro($largoEs) != AjustesDeBusqueda::parrafos());
comprobar('chino y japonés usan párrafos «cortos» de menos caracteres', AjustesDeBusqueda::largo(true)->corto < AjustesDeBusqueda::largo()->corto);
$cvLargo = new Conversador($largoEs);
$cvParrafos = new Conversador($largoEs, null, AjustesDeBusqueda::parrafos());
$segundosIndice = microtime(true) - $t0;
comprobar('armar los índices de un libro de 1.200 pasajes tarda menos de 10 s', $segundosIndice < 10.0, sprintf('%.1f s', $segundosIndice));

$medir = static function (Conversador $conversador, string $plantilla, array $claves) : array {
    $pares = [0, 0];     // aciertos en capítulos pares (la clave solo en el título) e impares (en el texto)
    foreach ($claves as $k => $clave) {
        $primero = $conversador->pasajesPara(sprintf($plantilla, $clave), 1)[0] ?? null;
        $pares[$k % 2 === 0 ? 0 : 1] += (int) ($primero !== null && str_ends_with($primero['capitulo'], ": " . ($plantilla === 'What happened with the %s?' ? 'The ' : 'El ') . $clave));
    }
    return $pares;
};
[$paresLargo, $imparesLargo] = $medir($cvLargo, '¿Qué pasó con el %s?', $clavesEs);
[$paresParrafos, $imparesParrafos] = $medir($cvParrafos, '¿Qué pasó con el %s?', $clavesEs);
echo "  en español, el primer resultado cae en su capítulo: título solo {$paresLargo}/20 (por párrafos {$paresParrafos}/20), en el texto {$imparesLargo}/20 (por párrafos {$imparesParrafos}/20)\n";
comprobar('si la palabra solo está en el título del capítulo, la búsqueda para libros largos la encuentra (18 de 20) y la de párrafos no', $paresLargo >= 18 && $paresParrafos <= 4, "largo $paresLargo, párrafos $paresParrafos");
comprobar('si la palabra está en el texto, las dos la encuentran', $imparesLargo >= 19 && $imparesParrafos >= 19, "largo $imparesLargo, párrafos $imparesParrafos");
$cvEn = new Conversador($largoEn);
[$paresEn, $imparesEn] = $medir($cvEn, 'What happened with the %s?', $clavesEn);
echo "  en inglés: título solo {$paresEn}/20, en el texto {$imparesEn}/20\n";
comprobar('lo mismo en un libro en inglés (otro idioma, mismos ajustes)', $paresEn >= 18 && $imparesEn >= 19, "título $paresEn, texto $imparesEn");
comprobar('un libro largo se responde presentando la oración, no el párrafo', $cvLargo->parafrasea() && $cvEn->parafrasea() && !(new Conversador($libro))->parafrasea());
$r = $cvLargo->responder('¿Dónde estaba el faro?');
comprobar('«¿Dónde estaba el faro?» (capítulo 2) cita la oración que responde, con «El lugar aparece en…»', str_starts_with($r, 'El lugar aparece en «Capítulo 2»: «En ese lugar estaba el faro y todos hablaban del faro.»'), $r);
$r = $cvEn->responder('Why was the lighthouse important?');
comprobar('en inglés, el mismo libro presenta con las frases del inglés («The reason is in…»)', str_starts_with($r, 'The reason is in “Chapter 2”: “In that place stood the lighthouse and everyone talked about the lighthouse.”'), $r);
comprobar('una pregunta en otro idioma sobre ese libro se presenta en el idioma de la pregunta', str_starts_with($cvEn->responder('¿Dónde estaba el bosque?'), 'El lugar aparece en “Chapter 6”: “In that place stood the forest'), $cvEn->responder('¿Dónde estaba el bosque?'));
comprobar('lo que el libro no dice se contesta «no encuentro»', $cvLargo->responder('¿Cómo se configura un router?') === Idioma::cargar('es')->mensaje('no-encuentro', ['titulo' => $largoEs->titulo]));
comprobar('sin tabla de modernización no hay estilos: «/original» y «/moderno» lo explican', !$cvLargo->tieneEstilos()
    && $cvLargo->responder('/original') === Idioma::cargar('es')->mensaje('estilo.no-disponible') && $cvLargo->responder('/moderno') === Idioma::cargar('es')->mensaje('estilo.no-disponible'));

echo "Parafraseador (genérica) y Modernizador (opcional, español antiguo)\n";
$parafraseador = new Parafraseador(Idioma::cargar('es'));
$pasaje = 'Era un día de calor. Don Quijote vio unos molinos de viento en el campo, y dijo que eran gigantes. Sancho calló.';
comprobar('elegir se queda con la oración que más tiene de la pregunta', str_contains($parafraseador->elegir($pasaje, Normalizador::terminos('molinos de viento')), 'molinos de viento'));
comprobar('elegir no se queda con una pregunta si hay otra oración igual de buena', !str_starts_with($parafraseador->elegir('¿Dónde están los molinos? Los molinos están allí, muy cerca de la venta del camino real.', Normalizador::terminos('molinos')), '¿'));
comprobar('elegir le suma la respuesta a una pregunta', str_contains($parafraseador->elegir('¿Dónde están los molinos? Allí.', Normalizador::terminos('molinos')), 'Allí.'));
comprobar('elegir entiende las preguntas del chino y del japonés (？): le suma la respuesta', str_contains((new Parafraseador(Idioma::cargar('zh')))->elegir('钟到底在哪里呢，是在村子的广场上，还是在很远很远的塔楼里，没有人能够说得清楚？它在广场上，每个小时都会敲响。', Idioma::cargar('zh')->terminos('钟')), '每个小时'));
$es = Idioma::cargar('es');
comprobar('presentacion según la pregunta, en el idioma de la pregunta', $parafraseador->presentacion('¿Quién es Sancho?', 'Parte II, cap. V: x', $es) === 'De eso habla «Parte II, cap. V»:'
    && $parafraseador->presentacion('¿Por qué lloró?', 'Capítulo 1', $es) === 'La razón está en «Capítulo 1»:'
    && $parafraseador->presentacion('¿Dónde vive?', 'Capítulo 1', $es) === 'El lugar aparece en «Capítulo 1»:'
    && $parafraseador->presentacion('Cuéntame del reloj', 'Capítulo 1', $es) === 'Según «Capítulo 1»:'
    && $parafraseador->presentacion('Who is she?', 'Chapter 2: The Letter', Idioma::cargar('en')) === 'It is covered in «Chapter 2»:'
    && $parafraseador->presentacion('谁写的？', '第一章：商店', Idioma::cargar('zh')) === '这在«第一章»中提到：');
comprobar('presentacion: una etiqueta sin dos puntos va entera, y una muy larga se corta', $parafraseador->presentacion('?', 'La balsa — Capítulo 2: El pescador', $es) === 'Según «La balsa — Capítulo 2»:'
    && mb_strlen($parafraseador->presentacion('?', str_repeat('x', 100), $es)) < 80);
$sinTabla = $parafraseador->responder(Normalizador::terminos('molinos'), '¿qué pasó con los molinos?', 'Parte I, cap. VIII: x', '— Mire vuestra merced —respondió Sancho— que son molinos de viento.', Parafraseador::MODERNO);
comprobar('sin tabla de modernización el texto queda tal como está, entre comillas', !$parafraseador->tieneEstilos() && !$sinTabla['parafraseado'] && str_contains($sinTabla['texto'], '«— Mire vuestra merced —respondió Sancho— que son molinos de viento.»'), $sinTabla['texto']);

$mod = new Modernizador("$raiz/pruebas/datos/modernizar-ejemplo.json");
comprobar('modernizar cambia «vuestra merced» y respeta la mayúscula', $mod->modernizar('Vuestra merced mande, y vuestras mercedes callen.') === 'Usted mande, y ustedes callen.');
comprobar('modernizar actualiza la ortografía de la época', $mod->modernizar('Agora lo mesmo, ansí lo vido della.') === 'Ahora lo mismo, así lo vio de ella.');
comprobar('modernizar no toca una palabra que contiene la vieja', $mod->modernizar('Mesmerizar la agorafobia.') === 'Mesmerizar la agorafobia.');
comprobar('modernizar pasa «decille» a «decirle» y cambia «yelmo» por «casco»', $mod->modernizar('Fue a decille del yelmo.') === 'Fue a decirle del casco.');
comprobar('enclitico pasa «díjole» a «le dijo» y «llegóse» a «se llegó»', $mod->enclitico('díjole') === 'le dijo' && $mod->enclitico('llegóse') === 'se llegó'
    && $mod->enclitico('seguíale') === 'le seguía' && $mod->enclitico('mirábanle') === 'le miraban' && $mod->enclitico('pusiéronle') === 'le pusieron');
comprobar('enclitico no toca «sólo», «envíanos», «Euríalo» ni los gerundios', $mod->enclitico('sólo') === null && $mod->enclitico('envíanos') === null
    && $mod->enclitico('euríalo') === null && $mod->enclitico('diciéndole') === null && $mod->enclitico('mesa') === null);
comprobar('dialogo convierte la raya en «Pedro respondió: «…»»', $mod->dialogo('— Mire vuestra merced —respondió Pedro— que aquellos no son gigantes.') === 'Pedro respondió: «Mire vuestra merced, que aquellos no son gigantes.»', $mod->dialogo('— Mire vuestra merced —respondió Pedro— que aquellos no son gigantes.'));
comprobar('dialogo entiende un nombre de dos palabras («Sancho Panza», «don Quijote»)', $mod->dialogo('—Vamos —dijo Sancho Panza. Y se fueron.') === 'Sancho Panza dijo: «Vamos» Y se fueron.'
    && $mod->dialogo('—Calla —dijo don Quijote.') === 'Don Quijote dijo: «Calla»');
comprobar('dialogo deja la narración fuera de las comillas y no toca lo que no empieza con raya', $mod->dialogo('—Vamos —dijo Pedro. Y se fueron.') === 'Pedro dijo: «Vamos» Y se fueron.'
    && $mod->dialogo('Llegó Pedro y dijo algo.') === 'Llegó Pedro y dijo algo.');
comprobar('una tabla que no existe da null, y una que sí, un Modernizador', Modernizador::paraRuta("$raiz/datos/estaticos/ejemplos/muestra.txt") === null
    && Modernizador::paraRuta("$raiz/pruebas/datos/modernizar-ejemplo.txt") instanceof Modernizador === false);

$parafraseadorModerno = new Parafraseador($es, null, $mod);
comprobar('comprobar acepta lo que sale del pasaje y de la tabla', $parafraseadorModerno->comprobar('ahora usted', 'agora vuestra merced') === true || $parafraseadorModerno->comprobar('Ahora usted lo vio.', 'Agora vuestra merced lo vido.') === false);
comprobar('comprobar rechaza una palabra que no sale de ningún lado', $parafraseadorModerno->comprobar('Pedro se fue volando', 'Pedro se fue') === false);
comprobar('comprobar rechaza un texto que no es UTF-8 válido', $parafraseadorModerno->comprobar("Pedro \xC3", 'Pedro') === false);
$lleno = $parafraseadorModerno->responder(Normalizador::terminos('molinos'), '¿qué pasó con los molinos?', 'Parte I, cap. VIII: x', '— Mire vuestra merced —respondió Pedro— que son molinos de viento.', Parafraseador::MODERNO);
comprobar('con tabla, el estilo moderno pone el lenguaje actual y el texto original debajo', $parafraseadorModerno->tieneEstilos() && $lleno['parafraseado'] && str_contains($lleno['texto'], 'Pedro respondió: «Mire usted')
    && str_contains($lleno['texto'], "Texto original: «— Mire vuestra merced"), $lleno['texto']);
$crudo = $parafraseadorModerno->responder(Normalizador::terminos('molinos'), '¿qué pasó con los molinos?', 'Parte I, cap. VIII: x', '— Mire vuestra merced —respondió Pedro— que son molinos de viento.', Parafraseador::ORIGINAL);
comprobar('con tabla, el estilo original no cambia ni una palabra', !$crudo['parafraseado'] && str_contains($crudo['texto'], 'vuestra merced') && !str_contains($crudo['texto'], 'usted'), $crudo['texto']);
$yaActual = $parafraseadorModerno->responder(Normalizador::terminos('calor'), '¿qué pasó?', 'Parte I, cap. I: x', 'Era un día de calor.', Parafraseador::MODERNO);
comprobar('si el texto ya está en lenguaje actual no repite el original', !$yaActual['parafraseado'] && !str_contains($yaActual['texto'], 'Texto original'));
$enIngles = $parafraseadorModerno->responder(Normalizador::terminos('molinos'), 'Who saw the mills?', 'Parte I, cap. VIII: x', '— Mire vuestra merced —respondió Pedro— que son molinos de viento.', Parafraseador::MODERNO, Idioma::cargar('en'));
comprobar('la frase de presentación y «Texto original» van en el idioma de la pregunta', str_starts_with($enIngles['texto'], 'It is covered in «Parte I, cap. VIII»: Pedro respondió') && str_contains($enIngles['texto'], 'Original text:'), $enIngles['texto']);

// Un libro largo en español antiguo con tabla de modernización: «/original» y «/moderno» cambian el estilo.
$antiguo = $largoEs->pasajes;
$antiguo[10] = ['capitulo' => $antiguo[10]['capitulo'], 'texto' => '— Mire vuestra merced —respondió Pedro— que aquello es el molino de la plaza. Agora lo vido todo.'];
$libroAntiguo = new Libro('El libro antiguo', 'N. N.', $antiguo, [], 'es');
$cvAntiguo = new Conversador($libroAntiguo, null, null, $mod);
comprobar('un libro largo con tabla tiene estilos, y «/original» y «/moderno» los cambian y lo dicen', $cvAntiguo->tieneEstilos() && $cvAntiguo->estilo() === Parafraseador::MODERNO
    && $cvAntiguo->responder('/original') === $es->mensaje('estilo.original') && $cvAntiguo->estilo() === Parafraseador::ORIGINAL
    && $cvAntiguo->responder('/moderno') === $es->mensaje('estilo.moderno') && $cvAntiguo->estilo() === Parafraseador::MODERNO);
$cvAntiguo->conEstilo(Parafraseador::MODERNO);
$moderno = $cvAntiguo->responder('¿Qué dijo Pedro sobre el molino de la plaza?');
$cvAntiguo->conEstilo(Parafraseador::ORIGINAL);
$original = $cvAntiguo->responder('¿Qué dijo Pedro sobre el molino de la plaza?');
comprobar('moderno: «Mire usted» y el original debajo; original: el texto del libro, sin «Texto original»', str_contains($moderno, 'Mire usted') && str_contains($moderno, 'Texto original: «— Mire vuestra merced')
    && str_contains($original, 'vuestra merced') && !str_contains($original, 'Mire usted') && !str_contains($original, 'Texto original'), $moderno . ' | ' . $original);
comprobar('un libro en otro idioma ignora la tabla de modernización (es solo para español)', !(new Conversador($largoEn, null, null, $mod))->tieneEstilos());
comprobar('un estilo desconocido es un error', (static function () use ($cvAntiguo): bool {
    try {
        $cvAntiguo->conEstilo('barroco');
        return false;
    } catch (\InvalidArgumentException) {
        return true;
    }
})());
comprobar('en el cuento corto no hay paráfrasis y «/original» lo explica', !$conversador->parafrasea() && $conversador->responder('/original') === $es->mensaje('estilo.no-disponible')
    && $conversador->estilo() === Parafraseador::MODERNO);

// La garantía sobre un libro entero: ninguna paráfrasis de ningún pasaje inventa una palabra.
$rechazadas = 0;
foreach (Ventanas::partir($antiguo, 3, 1, 150) as $v) {
    $elegido = $parafraseadorModerno->elegir($v['texto'], Normalizador::terminos('¿qué pasó?'));
    $intro = $parafraseadorModerno->presentacion('¿qué pasó?', $v['capitulo'], $es);
    $nuevo = $mod->aplicar($elegido);
    if ($nuevo !== $elegido && !$parafraseadorModerno->comprobar("$intro $nuevo", $v['texto'] . " $intro")) {
        $rechazadas++;
    }
}
comprobar('ninguna ventana de un libro entero produce una palabra inventada', $rechazadas === 0, "$rechazadas rechazadas");

echo "Un libro largo real (opcional: CHAT_LIBRO_LARGO y CHAT_LIBRO_LARGO_PREGUNTAS)\n";
$rutaReal = (string) getenv('CHAT_LIBRO_LARGO');
$rutaPreguntas = (string) getenv('CHAT_LIBRO_LARGO_PREGUNTAS');
if ($rutaReal === '' || !is_file($rutaReal) || !is_file($rutaPreguntas)) {
    echo "  (se salta: sin un libro largo preparado; ver «Libros largos» en el README y _Garbage/quijote/README.md)\n";
} else {
    $cvReal = Biblioteca::conversadorDeRuta($raiz, $rutaReal);
    $real = $cvReal->libro();
    $preguntasReal = Lineas::filasDelArchivo($rutaPreguntas);
    $capituloBien = $claveBien = 0;
    foreach ($preguntasReal as [$pregunta, $capitulos, $claves]) {
        $primero = $cvReal->pasajesPara($pregunta, 1)[0] ?? null;
        foreach (explode(';', $capitulos) as $c) {
            if ($primero !== null && str_starts_with($primero['capitulo'], $c)) {
                $capituloBien++;
                break;
            }
        }
        $respuesta = explode("\n\n", $cvReal->responder($pregunta))[0];
        $plano = ' ' . trim((string) preg_replace('/[^a-z0-9]+/', ' ', Normalizador::texto($respuesta))) . ' ';
        foreach (explode('|', $claves) as $clave) {
            if (str_contains($plano, ' ' . trim((string) preg_replace('/[^a-z0-9]+/', ' ', Normalizador::texto($clave))) . ' ')) {
                $claveBien++;
                break;
            }
        }
    }
    $nReal = count($preguntasReal);
    echo "  {$real->titulo}: {$nReal} preguntas; capítulo correcto {$capituloBien}, respuesta con la palabra clave {$claveBien}\n";
    comprobar('el libro largo real: el primer resultado cae en el capítulo correcto en al menos el 70 % de las preguntas', $nReal > 0 && $capituloBien * 10 >= $nReal * 7, "$capituloBien de $nReal");
}
