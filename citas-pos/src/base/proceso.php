<?php

declare(strict_types=1);

/** Correr un programa externo con un texto por su entrada, con tiempo máximo (lo usa el segundo etiquetador). */

/**
 * Corre un programa en $carpeta con $texto por su entrada estándar y devuelve lo que escribió en la salida estándar.
 *
 * Escribe la entrada y lee la salida y los errores a la vez (stream_select): leerlos uno detrás de otro se quedaba
 * esperando para siempre si el programa llenaba el búfer de errores (unos 64 KB) mientras se leía la salida.
 * Si no termina en $segundosMaximos, se para el proceso y se lanza una excepción.
 *
 * @param list<string> $orden el programa y sus argumentos
 * @param array<string, string> $variables el entorno con el que corre
 * @param string $nombre cómo se llama el programa en los mensajes («El etiquetador»)
 * @throws RuntimeException si no se puede correr, sale con un código distinto de 0 o tarda demasiado
 */
function salidaDeProceso(array $orden, string $carpeta, array $variables, string $texto, int $segundosMaximos, string $nombre): string
{
    $proceso = @proc_open(
        $orden,
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $tubos,
        $carpeta,
        $variables,
    );
    if (!is_resource($proceso)) {
        throw new RuntimeException("No se pudo correr {$orden[0]} en $carpeta.");
    }
    foreach ($tubos as $tubo) {
        stream_set_blocking($tubo, false);
    }
    $entrada = $tubos[0];
    $porEscribir = $texto;
    if ($porEscribir === '') {
        fclose($entrada);
        $entrada = null;
    }
    $leidos = [1 => '', 2 => ''];
    $abiertos = [1 => $tubos[1], 2 => $tubos[2]];
    $limite = microtime(true) + $segundosMaximos;
    while ($abiertos !== []) {
        $restante = $limite - microtime(true);
        if ($restante <= 0) {
            proc_terminate($proceso, 9);
            foreach (array_filter([$entrada, ...array_values($abiertos)]) as $tubo) {
                fclose($tubo);
            }
            proc_close($proceso);
            throw new RuntimeException("$nombre no terminó en $segundosMaximos s: se paró.");
        }
        $leer = array_values($abiertos);
        $escribir = $entrada !== null ? [$entrada] : [];
        $excepto = null;
        $segundos = (int) floor($restante);
        if (@stream_select($leer, $escribir, $excepto, $segundos, (int) (($restante - $segundos) * 1_000_000)) === false) {
            continue; // una señal interrumpió la espera: se vuelve a mirar el tiempo y a esperar
        }
        if ($escribir !== []) { // stream_select() deja en $escribir solo lo que se puede escribir ahora: la entrada, si sigue abierta
            $escritos = @fwrite($entrada, $porEscribir);
            $porEscribir = $escritos === false ? '' : substr($porEscribir, $escritos); // false: el proceso ya cerró su entrada
            if ($porEscribir === '') {
                fclose($entrada);
                $entrada = null;
            }
        }
        foreach ($leer as $tubo) {
            $cual = $tubo === $tubos[1] ? 1 : 2;
            $trozo = fread($tubo, 65536);
            if ($trozo !== false && $trozo !== '') {
                $leidos[$cual] .= $trozo;
            } elseif (feof($tubo)) {
                fclose($tubo);
                unset($abiertos[$cual]);
            }
        }
    }
    if ($entrada !== null) {
        fclose($entrada);
    }
    $codigo = proc_close($proceso);
    if ($codigo !== 0) {
        throw new RuntimeException("$nombre salió con código $codigo: " . trim($leidos[2]));
    }
    return $leidos[1];
}
