<?php

declare(strict_types=1);

/**
 * El dominio principal de una dirección, para saber si dos fuentes son del mismo sitio: sin mayúsculas, sin «www.»
 * ni subdominios (es.wikisource.org y en.wikisource.org son wikisource.org), y con tres niveles bajo los sufijos de
 * dos niveles más comunes (example.co.uk, example.com.mx). Una dirección IP se devuelve entera: no tiene dominio, y
 * recortarla haría pasar 10.0.0.1 y 192.168.0.1 por el mismo sitio.
 */
function dominioPrincipal(string $url): string
{
    $host = rtrim(mb_strtolower((string) parse_url($url, PHP_URL_HOST)), '.');
    $partes = explode('.', $host);
    if (count($partes) <= 2 || filter_var($host, FILTER_VALIDATE_IP) !== false) {
        return $host;
    }
    $ultima = $partes[count($partes) - 1];
    $penultima = $partes[count($partes) - 2];
    $dosNiveles = strlen($ultima) === 2 && in_array($penultima, ['co', 'com', 'org', 'net', 'gov', 'edu', 'ac', 'or', 'ne', 'go'], true);
    return implode('.', array_slice($partes, $dosNiveles ? -3 : -2));
}
