<?php

declare(strict_types=1);

/**
 * Baja el texto de una fuente (una página de Wikisource, el OCR de un escaneo de archive.org…) con reintentos y deja
 * su huella, para que verificar una cita se pueda repetir. No esquiva ningún bloqueo: si el sitio responde con el
 * desafío de un servicio anti-bots, sale con 2 y lo dice.
 *
 *   php citas-pos/bin/bajar-fuente.php <url> --destino=<archivo> [--intentos=4] [--espera=20] [--buscar=<texto>]
 *
 * - Solo https:// (y http:// hacia 127.0.0.1 o localhost, para las pruebas).
 * - Reintenta los cortes de conexión, el 429 y el 503, esperando --espera segundos por intento (o lo que pida
 *   Retry-After, con tope de 120).
 * - Escribe el cuerpo en --destino y muestra el estado, el tamaño y el SHA-256: ese hash es la prueba de qué se leyó.
 * - Con --buscar muestra hasta 5 líneas que contienen el texto (sin distinguir saltos de línea), con su número.
 *
 * Códigos de salida: 0 bien, 1 error de uso o de red, 2 bloqueo anti-bots.
 */

require_once __DIR__ . '/lib/fuentes.php';

const SALIDA_BLOQUEO = 2;

/** @return array{int, array<string, string>, string} estado (0 si no hubo respuesta), cabeceras y cuerpo */
function pedir(string $url): array
{
    $contexto = stream_context_create(['http' => [
        'method' => 'GET', 'header' => "User-Agent: " . AGENTE . "\r\nAccept: text/plain, text/html, application/json\r\n",
        'timeout' => 60, 'ignore_errors' => true, 'follow_location' => 1, 'max_redirects' => 5,
    ]]);
    $cuerpo = @file_get_contents($url, false, $contexto);
    // PHP 8.4 añade http_get_last_response_headers() y 8.5 da por obsoleta la variable local $http_response_header.
    $lineas = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($http_response_header ?? []);
    [$estado, $cabeceras] = leerCabeceras($lineas ?? []);
    return [$estado, $cabeceras, $cuerpo === false ? '' : $cuerpo];
}

function urlPermitida(string $url): bool
{
    $esquema = parse_url($url, PHP_URL_SCHEME);
    $host = parse_url($url, PHP_URL_HOST);
    return $esquema === 'https' && is_string($host) && $host !== ''
        || $esquema === 'http' && in_array($host, ['127.0.0.1', 'localhost'], true);
}

/** @param list<string> $argv */
function main(array $argv): int
{
    $url = null;
    $opciones = ['destino' => null, 'intentos' => '4', 'espera' => '20', 'buscar' => null];
    foreach (array_slice($argv, 1) as $a) {
        if (preg_match('/^--(destino|intentos|espera|buscar)=(.*)\z/su', $a, $m) === 1) {
            $opciones[$m[1]] = $m[2];
        } elseif ($url === null && !str_starts_with($a, '--')) {
            $url = $a;
        } else {
            fwrite(STDERR, "Argumento desconocido: $a\n");
            return 1;
        }
    }
    if ($url === null || !textoNoVacio($opciones['destino'])) {
        fwrite(STDERR, "Uso: bajar-fuente.php <url> --destino=<archivo> [--intentos=4] [--espera=20] [--buscar=<texto>]\n");
        return 1;
    }
    if (!urlPermitida($url)) {
        fwrite(STDERR, "La url debe ser https:// (o http:// hacia 127.0.0.1 o localhost): $url\n");
        return 1;
    }
    foreach (['intentos', 'espera'] as $k) {
        if (!ctype_digit((string) $opciones[$k]) || (int) $opciones[$k] < ($k === 'intentos' ? 1 : 0)) {
            fwrite(STDERR, "--$k debe ser un entero" . ($k === 'intentos' ? ' de 1 o más' : '') . ".\n");
            return 1;
        }
    }
    $maximo = (int) $opciones['intentos'];
    $base = (int) $opciones['espera'];

    for ($intento = 1;; $intento++) {
        [$estado, $cabeceras, $cuerpo] = pedir($url);
        if (esBloqueoAntibots($estado, $cabeceras)) {
            fwrite(STDERR, "BLOQUEO  $url responde con el desafío de un servicio anti-bots (estado $estado). No se esquiva: usa otra fuente.\n");
            return SALIDA_BLOQUEO;
        }
        if ($estado >= 200 && $estado < 300) {
            break;
        }
        $espera = esperaAntesDeReintentar($estado, $cabeceras, $intento, $maximo, $base);
        if ($espera === null) {
            fwrite(STDERR, "ERROR  $url: estado $estado tras $intento intento(s).\n");
            return 1;
        }
        fwrite(STDERR, "Intento $intento: estado $estado; espero {$espera} s.\n");
        sleep($espera);
    }

    $destino = (string) $opciones['destino'];
    if (@file_put_contents($destino, $cuerpo) === false) {
        fwrite(STDERR, "ERROR  no se pudo escribir $destino\n");
        return 1;
    }
    printf("estado %d, %d bytes, sha256 %s, guardado en %s\n", $estado, strlen($cuerpo), hash('sha256', $cuerpo), $destino);

    if (textoNoVacio($opciones['buscar'])) {
        $buscado = normalizarTexto((string) $opciones['buscar']);
        $lineas = preg_split('/\R/u', $cuerpo) ?: [];
        $halladas = 0;
        foreach ($lineas as $i => $linea) {
            if (str_contains(normalizarTexto($linea), $buscado)) {
                printf("  línea %d: %s\n", $i + 1, trim($linea));
                if (++$halladas === 5) {
                    break;
                }
            }
        }
        echo $halladas === 0 ? "  «{$opciones['buscar']}» no aparece línea a línea (puede estar partido entre dos).\n" : '';
    }
    return 0;
}

exit(main($argv));
