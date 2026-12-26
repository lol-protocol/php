<?php

declare(strict_types=1);

/**
 * Bajar el texto de una fuente por HTTP con reintentos. No esquiva ningún bloqueo: si el sitio responde con el
 * desafío de un servicio anti-bots, se para (BloqueoAntibotsException) y se usa otra fuente.
 */

/** Cómo se identifica el cliente: dice lo que es, sin imitar un navegador. */
const AGENTE_DE_DESCARGA = 'citas-pos-verificacion/1.0 (comprobacion de citas; repositorio lol-protocol/php)';

/** Más que esto no se espera entre dos intentos, aunque el sitio pida más en Retry-After. */
const ESPERA_MAXIMA_ENTRE_INTENTOS = 120;

/** Cuántas redirecciones se siguen antes de rendirse. */
const REDIRECCIONES_MAXIMAS = 5;

/** El sitio respondió con el desafío de un servicio anti-bots (Cloudflare): no se reintenta ni se esquiva. */
final class BloqueoAntibotsException extends RuntimeException
{
}

/**
 * Las cabeceras de una respuesta HTTP ($http_response_header) como mapa en minúsculas, y su código de estado.
 *
 * @param list<string> $lineas
 * @return array{int, array<string, string>}
 */
function leerCabeceras(array $lineas): array
{
    $estado = 0;
    $cabeceras = [];
    foreach ($lineas as $linea) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $linea, $coincidencia) === 1) {
            $estado = (int) $coincidencia[1]; // con redirecciones hay varias: vale la última
            $cabeceras = [];
        } elseif (str_contains($linea, ':')) {
            [$nombre, $valor] = explode(':', $linea, 2);
            $cabeceras[mb_strtolower(trim($nombre))] = trim($valor);
        }
    }
    return [$estado, $cabeceras];
}

/**
 * ¿Es el desafío de un servicio anti-bots (Cloudflare)?
 *
 * @param array<string, string> $cabeceras en minúsculas, como las devuelve leerCabeceras()
 */
function esBloqueoAntibots(int $estado, array $cabeceras): bool
{
    if (isset($cabeceras['cf-mitigated'])) {
        return true;
    }
    return $estado === 403 && (str_contains(mb_strtolower($cabeceras['server'] ?? ''), 'cloudflare') || isset($cabeceras['cf-ray']));
}

/**
 * Qué hacer tras una respuesta: los segundos que se esperan antes del siguiente intento, o null si no hay que
 * reintentar (éxito, error definitivo o intentos agotados). 429 y 503 respetan Retry-After (con tope); el estado 0
 * es un corte de conexión (archive.org los da a ratos). El resto de los errores, incluido un 403, son definitivos.
 *
 * @param array<string, string> $cabeceras
 */
function esperaAntesDeReintentar(int $estado, array $cabeceras, int $intento, int $maximo, int $base): ?int
{
    if ($intento >= $maximo) {
        return null;
    }
    if ($estado === 0 || $estado === 429 || $estado === 503) {
        $pedida = isset($cabeceras['retry-after']) && ctype_digit($cabeceras['retry-after']) ? (int) $cabeceras['retry-after'] : 0;
        return min(ESPERA_MAXIMA_ENTRE_INTENTOS, max($base * $intento, $pedida));
    }
    return null;
}

/** Solo https:// (y http:// hacia 127.0.0.1 o localhost, para las pruebas). */
function esUrlPermitida(string $url): bool
{
    $esquema = parse_url($url, PHP_URL_SCHEME);
    $host = parse_url($url, PHP_URL_HOST);
    return $esquema === 'https' && is_string($host) && $host !== ''
        || $esquema === 'http' && in_array($host, ['127.0.0.1', 'localhost'], true);
}

/** La url absoluta a la que apunta la cabecera Location de una respuesta a $actual (absoluta, //host, /ruta o relativa). */
function resolverRedireccion(string $actual, string $location): string
{
    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $location) === 1) {
        return $location;
    }
    $esquema = (string) parse_url($actual, PHP_URL_SCHEME);
    $puerto = parse_url($actual, PHP_URL_PORT);
    $origen = $esquema . '://' . parse_url($actual, PHP_URL_HOST) . ($puerto !== null ? ":$puerto" : '');
    if (str_starts_with($location, '//')) {
        return $esquema . ':' . $location;
    }
    if (str_starts_with($location, '/')) {
        return $origen . $location;
    }
    $ruta = (string) parse_url($actual, PHP_URL_PATH);
    $ruta = $ruta === '' ? '/' : $ruta;
    return $origen . substr($ruta, 0, (int) strrpos($ruta, '/') + 1) . $location;
}

/** ¿Se puede seguir una redirección de $actual a $destino? Debe ser una url permitida y no bajar de https a http. */
function redireccionPermitida(string $actual, string $destino): bool
{
    return esUrlPermitida($destino)
        && !(parse_url($actual, PHP_URL_SCHEME) === 'https' && parse_url($destino, PHP_URL_SCHEME) !== 'https');
}

/**
 * Pide una url y sigue sus redirecciones a mano, comprobando cada destino: PHP las seguiría a cualquier host y a http://.
 *
 * @return array{int, array<string, string>, string} estado (0 si no hubo respuesta), cabeceras y cuerpo
 * @throws RuntimeException si redirige a una url no permitida o hay demasiadas redirecciones
 */
function pedirUrl(string $url): array
{
    $contexto = stream_context_create(['http' => [
        'method' => 'GET', 'header' => "User-Agent: " . AGENTE_DE_DESCARGA . "\r\nAccept: text/plain, text/html, application/json\r\n",
        'timeout' => 60, 'ignore_errors' => true, 'follow_location' => 0,
    ]]);
    $actual = $url;
    for ($redirecciones = 0;; $redirecciones++) {
        $cuerpo = @file_get_contents($actual, false, $contexto);
        // PHP 8.4 añade http_get_last_response_headers() y 8.5 da por obsoleta la variable local $http_response_header.
        $lineas = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($http_response_header ?? []);
        [$estado, $cabeceras] = leerCabeceras($lineas ?? []);
        if (!in_array($estado, [301, 302, 303, 307, 308], true) || !isset($cabeceras['location'])) {
            return [$estado, $cabeceras, $cuerpo === false ? '' : $cuerpo];
        }
        if ($redirecciones >= REDIRECCIONES_MAXIMAS) {
            throw new RuntimeException("$url: más de " . REDIRECCIONES_MAXIMAS . ' redirecciones.');
        }
        $destino = resolverRedireccion($actual, $cabeceras['location']);
        if (!redireccionPermitida($actual, $destino)) {
            throw new RuntimeException("$url redirige a una url no permitida (solo https://, sin bajar de https a http): $destino");
        }
        $actual = $destino;
    }
}

/**
 * Baja una url reintentando los cortes, el 429 y el 503.
 *
 * @param callable(string): void $avisar recibe un aviso por cada reintento
 * @return array{int, string} estado y cuerpo
 * @throws BloqueoAntibotsException si el sitio responde con un desafío anti-bots
 * @throws RuntimeException si el estado final no es un éxito
 */
function descargarConReintentos(string $url, int $intentosMaximos, int $esperaBase, callable $avisar): array
{
    for ($intento = 1;; $intento++) {
        [$estado, $cabeceras, $cuerpo] = pedirUrl($url);
        if (esBloqueoAntibots($estado, $cabeceras)) {
            throw new BloqueoAntibotsException("$url responde con el desafío de un servicio anti-bots (estado $estado). No se esquiva: usa otra fuente.");
        }
        if ($estado >= 200 && $estado < 300) {
            return [$estado, $cuerpo];
        }
        $espera = esperaAntesDeReintentar($estado, $cabeceras, $intento, $intentosMaximos, $esperaBase);
        if ($espera === null) {
            throw new RuntimeException("$url: estado $estado tras $intento intento(s).");
        }
        $avisar("Intento $intento: estado $estado; espero {$espera} s.");
        sleep($espera);
    }
}
