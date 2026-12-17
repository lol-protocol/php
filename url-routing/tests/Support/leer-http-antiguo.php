<?php

declare(strict_types=1);

/**
 * GET con file_get_contents() para PHP anterior a 8.4: devuelve [cuerpo, cabeceras] leyendo la variable mágica
 * $http_response_header. Vive aparte y solo se carga donde hace falta, porque PHP 8.5 avisa de obsolescencia con
 * solo ver ese nombre al compilar el archivo.
 *
 * @param resource $contexto
 * @return array{0:string|false,1:list<string>}
 */
function leerHttpAntiguo(string $url, $contexto): array
{
    $cuerpo = file_get_contents($url, false, $contexto);
    return [$cuerpo, $http_response_header ?? []];
}
