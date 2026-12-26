<?php

declare(strict_types=1);

/** Qué urls se piden y a dónde se puede seguir una redirección: lógica pura, sin red (la descarga está en descarga.php). */

/** Cuántas redirecciones se siguen antes de rendirse. */
const REDIRECCIONES_MAXIMAS = 5;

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
