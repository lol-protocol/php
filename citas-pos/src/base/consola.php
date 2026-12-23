<?php

declare(strict_types=1);

/** Lo que comparten los scripts de bin/ con la línea de comandos: leer opciones y avisar de un error. */

/** El valor de «--nombre=valor» (puede ser vacío), o null si el argumento no es de esa opción. */
function valorDeOpcion(string $argumento, string $nombre): ?string
{
    $prefijo = "--$nombre=";
    return str_starts_with($argumento, $prefijo) ? substr($argumento, strlen($prefijo)) : null;
}

/** El error de un argumento que el script no conoce o que no vale: quien lo atrapa lo muestra con avisarError(). */
function argumentoDesconocido(string $argumento): InvalidArgumentException
{
    return new InvalidArgumentException("Argumento desconocido o inválido: $argumento");
}

/**
 * Rechaza todo argumento que no sea una de las banderas dadas ($argv[0], el nombre del script, no cuenta): un error de
 * tecleo como «--comprobr» no debe pasar por «sin opciones» y escribir lo que se quería solo comprobar.
 *
 * @param list<string> $argv
 * @param list<string> $banderas
 * @throws InvalidArgumentException con argumentoDesconocido()
 */
function exigirSoloBanderas(array $argv, array $banderas): void
{
    foreach (array_slice($argv, 1) as $argumento) {
        if (!in_array($argumento, $banderas, true)) {
            throw argumentoDesconocido($argumento);
        }
    }
}

/** Escribe «ERROR  mensaje» en la salida de errores. Los scripts devuelven después su código de salida. */
function avisarError(string $mensaje): void
{
    fwrite(STDERR, "ERROR  $mensaje\n");
}

/** Avisa del error de una excepción y devuelve el código de salida del script: «catch (…) { return salirConError($error); }». */
function salirConError(Throwable $error, int $codigo = 1): int
{
    avisarError($error->getMessage());
    return $codigo;
}
