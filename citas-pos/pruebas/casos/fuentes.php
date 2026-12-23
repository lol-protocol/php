<?php

declare(strict_types=1);

/** Descarga de fuentes: reintentos, bloqueos y bajar-fuente.php. */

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
    igual(ESPERA_MAXIMA_ENTRE_INTENTOS, esperaAntesDeReintentar(429, ['retry-after' => '9999'], 1, 4, 20));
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

$pruebas['resolverRedireccion y redireccionPermitida: Location absoluta, //host, /ruta y relativa; sin bajar de https a http'] = function (): void {
    foreach ([
        ['https://a.org/x/y.txt', 'https://b.org/z', 'https://b.org/z'],
        ['https://a.org/x/y.txt', '//b.org/z', 'https://b.org/z'],
        ['https://a.org:8443/x/y.txt', '/z', 'https://a.org:8443/z'],
        ['https://a.org/x/y.txt', 'z', 'https://a.org/x/z'],
        ['https://a.org', 'z', 'https://a.org/z'],
    ] as [$actual, $location, $esperada]) {
        igual($esperada, resolverRedireccion($actual, $location));
    }
    verdadero(redireccionPermitida('https://a.org/x', 'https://b.org/y'), 'https a https debía pasar');
    verdadero(!redireccionPermitida('https://a.org/x', 'http://127.0.0.1/y'), 'https a http (ni a localhost) no debía pasar');
    verdadero(redireccionPermitida('http://127.0.0.1/x', 'http://localhost/y'), 'entre los hosts locales de las pruebas debía pasar');
    verdadero(!redireccionPermitida('http://127.0.0.1/x', 'http://127.0.0.2/y'), 'a otro host http no debía pasar');
    verdadero(!redireccionPermitida('https://a.org/x', 'ftp://b.org/y'), 'otro esquema no debía pasar');
};

$pruebas['bajar-fuente: sigue una redirección permitida, y rechaza la que sale a otro host o no termina'] = function (): void {
    [$base, $parar] = servidorLocal('<?php
        $u = $_SERVER["REQUEST_URI"];
        if ($u === "/ir") { header("Location: /destino", true, 302); exit; }
        if ($u === "/fuera") { header("Location: http://127.0.0.2:1/x", true, 302); exit; }
        if ($u === "/bucle") { header("Location: /bucle", true, 301); exit; }
        header("Content-Type: text/plain; charset=utf-8"); echo "llegó\n";');
    try {
        $destino = temporal() . '/fuente.txt';
        pasa(correr(RAIZ . '/bin/bajar-fuente.php', [$base . '/ir', "--destino=$destino"]), 'estado 200');
        igual("llegó\n", file_get_contents($destino));
        $otro = temporal() . '/no.txt';
        rechaza(correr(RAIZ . '/bin/bajar-fuente.php', [$base . '/fuera', "--destino=$otro"]), 'redirige a una url no permitida');
        rechaza(correr(RAIZ . '/bin/bajar-fuente.php', [$base . '/bucle', "--destino=$otro"]), 'más de 5 redirecciones');
        verdadero(!is_file($otro), 'escribió un destino aunque la redirección no valía');
    } finally {
        $parar();
    }
};

$pruebas['bajar-fuente: rechaza una url que no es https, un destino que falta y argumentos inválidos'] = function (): void {
    rechaza(correr(RAIZ . '/bin/bajar-fuente.php', ['http://example.org/x', '--destino=/tmp/x']), 'debe ser https');
    rechaza(correr(RAIZ . '/bin/bajar-fuente.php', ['https://example.org/x']), 'Uso:');
    rechaza(correr(RAIZ . '/bin/bajar-fuente.php', ['https://example.org/x', '--destino=/tmp/x', '--intentos=0']), '--intentos debe ser');
    rechaza(correr(RAIZ . '/bin/bajar-fuente.php', ['https://example.org/x', '--destino=/tmp/x', '--otra=1']), 'ERROR  Argumento desconocido');
};



$pruebas['fuentes: lineasConTexto con lo buscado vacío no devuelve nada, igual que contieneTexto'] = function (): void {
    igual([], lineasConTexto("a\nb\nc", ''));
    igual([], lineasConTexto("a\nb\nc", "  \n "));
    igual([[2, 'b']], lineasConTexto("a\nb\nc", 'b'));
};

$pruebas['fuentes: dominioPrincipal deja entera una dirección IP y sigue recortando los subdominios'] = function (): void {
    igual('10.0.0.1', dominioPrincipal('https://10.0.0.1/x'));
    verdadero(dominioPrincipal('https://10.0.0.1/x') !== dominioPrincipal('https://192.168.0.1/y'), 'dos IP distintas no son el mismo sitio');
    igual('wikisource.org', dominioPrincipal('https://es.wikisource.org/wiki/x'));
    igual('example.co.uk', dominioPrincipal('https://www.example.co.uk/'));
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
