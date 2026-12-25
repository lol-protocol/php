<?php

declare(strict_types=1);

/** El validador de citas (bin/comprobar-citas.php): lo que debe pasar, lo que debe rechazar y el largo del texto. */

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

// El largo del texto: un signo suelto no es una palabra, y en singular se dice «palabra».
$pruebas['comprobar-citas: un id, idioma, estado o fuentes de otro tipo se rechazan con un mensaje, sin traza'] = function (): void {
    foreach ([['id', ['x'], 'el id debe ser'], ['idioma', ['spa'], 'idioma desconocido «["spa"]»'], ['estado', ['verificada'], 'estado desconocido «["verificada"]»'], ['fuentes', ['a' => fuente('a.org')], 'fuentes debe ser una lista']] as [$campo, $valor, $mensaje]) {
        $r = correrComprobarCitas([verificada('spa-v1', [$campo => $valor])]);
        rechaza($r, $mensaje);
        verdadero(!preg_match('/Warning|Notice|Deprecated|Fatal|Stack trace/', $r[1]), "$campo: avisos de PHP: " . $r[1]);
    }
};

$pruebas['comprobar-citas: «citas» que no es una lista se rechaza, no se da por vacía'] = function (): void {
    rechaza(correrComprobarCitas(['a' => cita('spa-s1')]), '«citas» debe ser una lista de fichas');
};

$pruebas['comprobar-citas: un signo suelto («—») no cuenta como palabra'] = function (): void {
    rechaza(correrComprobarCitas([verificada('spa-p1', ['texto' => 'Una — frase — de — prueba — con'])]), 'el texto tiene 5 palabras');
    pasa(correrComprobarCitas([verificada('spa-p2', ['texto' => 'Una — frase — de — prueba con seis'])]), 'Citas correctas');
};
$pruebas['comprobar-citas: el mensaje dice «1 palabra» en singular'] = function (): void {
    rechaza(correrComprobarCitas([verificada('spa-p3', ['texto' => 'Hola'])]), 'el texto tiene 1 palabra;');
};
$pruebas['datos/estaticos/idiomas.json: solo el chino, el japonés y el tailandés van sin espacios'] = function (): void {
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
