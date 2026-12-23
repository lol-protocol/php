<?php

declare(strict_types=1);

/** Datos del repositorio, validador de citas, fechas e idiomas. */

$pruebas['Los datos del repositorio pasan todos los comprobadores'] = function (): void {
    // Con el reloj de verdad: los datos reales llevan fechas de consulta y de revisión posteriores a HOY_EN_PRUEBAS.
    $hoy = date('Y-m-d');
    pasa(correr(RAIZ . '/bin/comprobar-paleta.php', [], $hoy), 'Paleta correcta');
    pasa(correr(RAIZ . '/bin/prototipo.php', ['--comprobar'], $hoy), 'al día');
    pasa(correr(RAIZ . '/bin/render.php', ['--comprobar'], $hoy), 'al día');
    pasa(correr(RAIZ . '/bin/comprobar-citas.php', [], $hoy), 'Citas correctas');
    pasa(correr(RAIZ . '/bin/comprobar-revisiones.php', [], $hoy), 'Registro correcto');
};

$pruebas['datos/estaticos/idiomas.json tiene 30 idiomas, con códigos de 3 y de 2 letras únicos'] = function (): void {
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

$pruebas['esListaDeTextos: solo una lista no vacía de textos no vacíos'] = function (): void {
    verdadero(esListaDeTextos(['a', 'b c']), 'una lista de textos debería pasar');
    foreach ([null, 'a', [], [''], ['a', '  '], ['a', 1], ['a', null]] as $valor) {
        verdadero(!esListaDeTextos($valor), 'no debería pasar: ' . json_encode($valor));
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
$pruebas['langDelGrupoDeEjemplos devuelve el lang del grupo y rechaza uno que no vale'] = function (): void {
    igual('zh-Hans', langDelGrupoDeEjemplos(['html' => 'zh-Hans']));
    try {
        langDelGrupoDeEjemplos(['html' => 'es" onfocus="x']);
        verdadero(false, 'un lang con comillas debía lanzar');
    } catch (RuntimeException $e) {
        verdadero(str_contains($e->getMessage(), 'es" onfocus="x') && str_contains($e->getMessage(), 'ejemplos.json'), 'el mensaje nombra el archivo y el valor');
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

$pruebas['leerJson lanza RuntimeException con la ruta si el archivo no existe o no es JSON'] = function (): void {
    $dir = temporal();
    file_put_contents($dir . '/rota.json', '{rota');
    foreach (['rota.json' => 'no es JSON válido', 'no-existe.json' => 'No se pudo leer'] as $archivo => $trozo) {
        try {
            leerJson($dir . '/' . $archivo);
            verdadero(false, "$archivo debería lanzar");
        } catch (RuntimeException $error) {
            verdadero(str_contains($error->getMessage(), $archivo) && str_contains($error->getMessage(), $trozo), $error->getMessage());
        }
    }
    rechaza(correr(RAIZ . '/bin/comprobar-citas.php', [$dir . '/rota.json']), 'ERROR  ');
    borrar($dir);
};

$pruebas['fechaDesdeTexto acepta solo fechas del calendario; valorDeOpcion lee --nombre=valor'] = function (): void {
    igual('2024-02-29', fechaDesdeTexto('2024-02-29')?->format('Y-m-d'));
    igual(null, fechaDesdeTexto('2023-02-29'));
    igual(null, fechaDesdeTexto('2024-2-9'));
    verdadero(!esFechaValida(20240229), 'un número no es una fecha');
    igual('../x', valorDeOpcion('--segundo=../x', 'segundo'));
    igual('', valorDeOpcion('--segundo=', 'segundo'));
    igual(null, valorDeOpcion('--segundo-otro=1', 'segundo'));
    igual(null, valorDeOpcion('segundo=1', 'segundo'));
};

$pruebas['las filas de revisión: columnas completas y clave del elemento'] = function (): void {
    verdadero(esFilaDeRevisionCompleta(['spa', 'cita', 'spa-c1', 'correcto', 'x', '2026-01-01', '']), 'siete columnas');
    verdadero(!esFilaDeRevisionCompleta(['spa', 'cita', 'spa-c1']), 'tres columnas');
    igual('spa|etiquetas|spa-c1', claveDeElemento('spa', 'etiquetas', 'spa-c1'));
    igual('spa|cita|spa-c1', claveDeFila(['spa', 'cita', 'spa-c1', 'correcto', 'x', '2026-01-01', '']));
};

$pruebas['la paleta rechaza un color con salto de línea al final'] = function (): void {
    $paleta = leerJson(RAIZ . '/datos/estaticos/paleta.json');
    $paleta['categorias'][0]['claro'] .= "\n";
    $errores = erroresDeEstructuraDePaleta($paleta, categoriasPorCodigo($paleta));
    verdadero(count(array_filter($errores, static fn (string $e): bool => str_contains($e, 'no es #rrggbb'))) === 1, implode(' | ', $errores));
};
