<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: preguntas en un idioma sobre un libro en otro.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes (comprobar, carpeta_temporal, crear_arbol).
 */

use ChatLibros\Chat\Conversador;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Texto\Equivalencias;
use ChatLibros\Texto\DetectorDeIdioma;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Sinonimos;

echo "Preguntas en otro idioma (datos/estaticos/equivalencias.tsv)\n";
$eq = Equivalencias::estandar();
comprobar('el diccionario tiene unos 100 conceptos y una fila por concepto, con los 9 idiomas', $eq->cantidad() >= 90
    && count(array_filter(Lineas::filasDelArchivo("$raiz/datos/estaticos/equivalencias.tsv"), static fn (array $f): bool => count($f) === 9)) === $eq->cantidad());
$traducir = static fn (string $de, string $a, string $texto): array => $eq->traducir(Idioma::cargar($de)->terminos($texto), $de, $a);
comprobar('traduce una palabra común entre idiomas (letter → carta)', in_array('carta', $traducir('en', 'es', 'the letter'), true)
    && in_array('lettr', $traducir('fr', 'en', 'la lettre'), true) === false && in_array('let', $traducir('fr', 'en', 'la lettre'), true));
comprobar('traduce entre alfabetos distintos (письмо → 信, 手紙 → carta)', in_array('信', $traducir('ru', 'zh', 'письмо'), true)
    && in_array('carta', $traducir('ja', 'es', '手紙'), true) && in_array('手紙', $traducir('en', 'ja', 'letter'), true));
comprobar('en chino y japonés una palabra de dos caracteres sale por su par, no por cada carácter', $traducir('en', 'ja', 'letter') === ['手紙', '便'] || $traducir('en', 'ja', 'letter') === ['手紙', '便り']
    || (in_array('手紙', $traducir('en', 'ja', 'letter'), true) && !in_array('手', $traducir('en', 'ja', 'letter'), true)));
comprobar('una palabra que no está en el diccionario no se traduce', $traducir('en', 'es', 'Tomás dragon') === []);
comprobar('una entrada de varias palabras («come back») solo se llega a ella, no se sale de ella', in_array('back', Idioma::cargar('en')->terminos('come back'), true)
    && $traducir('en', 'es', 'back') === []);
comprobar('un diccionario vacío o que no existe no traduce nada ni falla', Equivalencias::desdeArchivo("$raiz/datos/no-existe.tsv")->cantidad() === 0
    && Equivalencias::desdeTexto("# nada\n\n")->traducir(['carta'], 'es', 'en') === []);
comprobar('las líneas con un código de idioma desconocido se saltan', Equivalencias::desdeTexto("es:carta\tzz:xx\ten:letter\n")->traducir(['carta'], 'es', 'en') === ['let']);

$candidatas = static fn (string $texto, string $libroIdioma): array => array_map(static fn (Idioma $i): string => $i->codigo, DetectorDeIdioma::candidatas($texto, Idioma::cargar($libroIdioma)));
comprobar('una pregunta en el idioma del libro no tiene idiomas candidatos', $candidatas('¿Qué decía la carta?', 'es') === [] && $candidatas('Where was the quay?', 'en') === []);
comprobar('una pregunta en inglés sobre un libro en español tiene a «en» como candidato', in_array('en', $candidatas('What did the letter say?', 'es'), true));
comprobar('una pregunta en portugués sobre un libro en español sale de «pt» cuando no es más española que portuguesa', in_array('pt', $candidatas('Como era a chuva?', 'es'), true));
comprobar('ideogramas solos son chinos o japoneses: el que no es el del libro', $candidatas('信上说了什么？', 'ja') === ['zh'] && $candidatas('信上说了什么？', 'zh') === ['ja'] && $candidatas('信上说了什么？', 'en') === ['zh', 'ja']);
comprobar('kana es japonés y cirílico es ruso, salvo que el libro ya lo sea', $candidatas('手紙には何が書いてありましたか？', 'zh') === ['ja'] && $candidatas('手紙には何が書いてありましたか？', 'ja') === []
    && $candidatas('Что говорилось в письме?', 'fr') === ['ru'] && $candidatas('Что говорилось в письме?', 'ru') === []);
comprobar('un nombre o una palabra suelta no tiene idioma: no se traduce', $candidatas('Lucía', 'en') === [] && $candidatas('', 'en') === [] && $candidatas('???', 'en') === []);
comprobar('con un idioma preferido, un empate lo gana ese («o que dizia a carta» es igual de es que de pt)',
    DetectorDeIdioma::detectar('o que dizia a carta', Idioma::cargar('pt'))->codigo === 'pt' && DetectorDeIdioma::detectar('o que dizia a carta', Idioma::cargar('es'))->codigo === 'es');

$libroEs = $muestras['es'];
$conEs = $conversadores['es'];
comprobar('los términos de una pregunta en inglés incluyen su traducción al español', in_array('carta', $conEs->terminosParaBuscar('What did the letter say?'), true));
comprobar('una pregunta en el idioma del libro busca igual que antes, sin términos extra de otros idiomas', $conEs->terminosParaBuscar('¿Qué decía la carta?') === Sinonimos::desdeArchivos("$raiz/datos/estaticos/sinonimos/es.tsv")->expandir(Idioma::cargar('es')->terminos('¿Qué decía la carta?')));
comprobar('«What did the letter say?» sobre el libro en español cita el pasaje de la carta, con la cabecera en inglés', str_starts_with($conEs->responder('What did the letter say?'), 'This is what the book says:')
    && str_contains($conEs->responder('What did the letter say?'), 'La carta decía solo tres líneas'));
comprobar('lo que el libro no dice se contesta en el idioma de la pregunta', $conEs->responder('Where are the dragons in the book?') === Idioma::cargar('en')->mensaje('no-encuentro', ['titulo' => $libroEs->titulo]));
comprobar('«hola» a un libro en inglés es un saludo, y se responde en español', str_starts_with($conversadores['en']->responder('hola'), 'Hola. Soy el asistente de “Tomás\'s Hours”')
    || str_starts_with($conversadores['en']->responder('hola'), 'Hola. Soy el asistente de «Tomás\'s Hours»'));
comprobar('«Hello» a un libro en español es un saludo, y se responde en inglés', str_starts_with($conEs->responder('Hello'), 'Hello. I am the assistant for “Las horas de Tomás”'));
comprobar('«谁写了这本书？» a un libro en inglés: el autor, en chino', $conversadores['en']->responder('谁写了这本书？') === Idioma::cargar('zh')->mensaje('autor', ['titulo' => $muestras['en']->titulo, 'autor' => $muestras['en']->autor]));
comprobar('la pregunta de seguimiento «¿y la hermana?» sigue contando términos en el idioma del libro', $conEs->cantidadDeTerminos('¿y la hermana?') === 1);

$porPar = [];
$preguntasCruzadas = $aciertosCruzados = 0;
$fallosCruzados = [];
foreach (Lineas::filasDelArchivo("$raiz/pruebas/datos/evaluacion-cruzada.tsv") as [$deIdioma, $ruta, $pregunta, $aceptables]) {
    $conversador = Biblioteca::conversadorDeRuta($raiz, "$raiz/$ruta");
    $libroC = $conversador->libro();
    $textosC = array_column($libroC->pasajes, 'texto');
    $acierto = false;
    foreach ($conversador->pasajesPara($pregunta, Conversador::MAX_CITAS) as $r) {
        if (in_array((string) array_search($r['texto'], $textosC, true), explode(',', $aceptables), true)) {
            $acierto = true;
            break;
        }
    }
    $par = "{$deIdioma}→{$libroC->idioma}";
    $porPar[$par] = ($porPar[$par] ?? 0) + (int) $acierto;
    $preguntasCruzadas++;
    $aciertosCruzados += (int) $acierto;
    if (!$acierto) {
        $fallosCruzados[] = "$par «{$pregunta}»";
    }
}
echo "  $aciertosCruzados de $preguntasCruzadas; por pareja: " . implode(', ', array_map(static fn (string $k, int $v): string => "$k $v/8", array_keys($porPar), $porPar)) . "\n";
comprobar('la evaluación cruzada acierta al menos 66 de las 72 preguntas', $preguntasCruzadas === 72 && $aciertosCruzados >= 66, "$aciertosCruzados de $preguntasCruzadas: " . implode('; ', $fallosCruzados));
comprobar('y al menos 6 de 8 en cada pareja de idiomas', count($porPar) === 9 && min($porPar) >= 6, json_encode($porPar, JSON_UNESCAPED_UNICODE) ?: '');

$filasCruzadas = 0;
foreach (Lineas::filasDelArchivo("$raiz/pruebas/datos/vectores-cruzados.tsv") as [$ruta, $pregunta, $terminosEsperados, $pasajeEsperado, $puntajeEsperado]) {
    $conversador = Biblioteca::conversadorDeRuta($raiz, "$raiz/$ruta");
    $libroC = $conversador->libro();
    $primero = $conversador->pasajesPara($pregunta, 1)[0] ?? null;
    $pasaje = $primero === null ? -1 : (int) array_search($primero['texto'], array_column($libroC->pasajes, 'texto'), true);
    $filasCruzadas++;
    if (implode(' ', $conversador->terminosParaBuscar($pregunta)) !== $terminosEsperados || $pasaje !== (int) $pasajeEsperado || sprintf('%.6f', $primero['puntaje'] ?? 0.0) !== $puntajeEsperado) {
        comprobar("$ruta «{$pregunta}»: términos, pasaje y puntaje", false, "obtuve «" . implode(' ', $conversador->terminosParaBuscar($pregunta)) . "», pasaje $pasaje");
    }
}
comprobar("las $filasCruzadas preguntas de pruebas/datos/vectores-cruzados.tsv dan los mismos términos, pasaje y puntaje", $filasCruzadas === 72, (string) $filasCruzadas);
