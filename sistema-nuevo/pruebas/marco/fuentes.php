<?php

declare(strict_types=1);

/** Leer el código fuente como texto: archivos, funciones y literales (para pruebas que vigilan el propio código). */

/**
 * Código fuente de todos los .php bajo $directorio, por ruta relativa. Para las pruebas que vigilan que un
 * patrón (un json_encode suelto, un 'error' => armado a mano...) no vuelva a aparecer fuera de su helper.
 *
 * @return array<string,string>
 */
function fuentes_php(string $directorio): array
{
    $fuentes = [];
    $archivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directorio, FilesystemIterator::SKIP_DOTS));
    foreach ($archivos as $archivo) {
        if ($archivo->getExtension() === 'php') {
            $fuentes[substr($archivo->getPathname(), strlen($directorio) + 1)] = (string) file_get_contents($archivo->getPathname());
        }
    }
    ksort($fuentes);
    return $fuentes;
}
/** El código fuente sin el cuerpo de una función o método (que cierra con "}" en la misma sangría que su "function"). */
function sin_funcion(string $fuente, string $nombre): string
{
    return (string) preg_replace('/^( *)(?:\w+ )*function ' . preg_quote($nombre, '/') . '\(.*?\n\1}\n/sm', '', $fuente);
}
/**
 * Rutas de los archivos (de $fuentes) donde $patron aparece, descontando el cuerpo de las funciones o métodos $helpers:
 * el único lugar donde está permitido.
 *
 * @param array<string,string> $fuentes
 * @param string[] $helpers
 * @return string[]
 */
function archivos_con_patron(array $fuentes, string $patron, array $helpers = []): array
{
    $encontrados = [];
    foreach ($fuentes as $ruta => $fuente) {
        foreach ($helpers as $helper) {
            $fuente = sin_funcion($fuente, $helper);
        }
        if (preg_match($patron, $fuente) === 1) {
            $encontrados[] = $ruta;
        }
    }
    return $encontrados;
}
/**
 * Los textos entre comillas simples o dobles de un código fuente PHP, sin sus comillas y sin mirar los comentarios:
 * para vigilar que un literal (una ruta, un SQL...) no aparezca fuera del archivo donde debe vivir.
 *
 * @return string[]
 */
function literales_de_texto(string $fuente): array
{
    $literales = [];
    foreach (token_get_all($fuente) as $token) {
        if (is_array($token) && $token[0] === T_CONSTANT_ENCAPSED_STRING) {
            $literales[] = substr($token[1], 1, -1);
        }
    }
    return $literales;
}
