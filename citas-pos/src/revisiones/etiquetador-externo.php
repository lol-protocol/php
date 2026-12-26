<?php

declare(strict_types=1);

/**
 * Correr el etiquetador POS de ../etiquetador-pos/ (Python 3.10 o más, sin dependencias) y leer lo que devuelve. Lo que se
 * hace con su resultado (pasarlo a la forma de citas-pos y guardarlo) está en segundo.php.
 */

const CARPETA_ETIQUETADOR_POR_DEFECTO = RAIZ_PROYECTO . '/../etiquetador-pos';

/** Cuánto se espera al etiquetador por cada frase antes de pararlo (--segundos= en bin/segundo-etiquetador.php). */
const SEGUNDOS_MAXIMOS_DEL_ETIQUETADOR = 120;

/**
 * Corre «python3 etiquetar.py --formato json» en la carpeta del etiquetador, con el texto por la entrada estándar, y
 * devuelve lo que escribió en la salida estándar.
 *
 * Escribe la entrada y lee la salida y los errores a la vez (stream_select): leerlos uno detrás de otro se quedaba
 * esperando para siempre si el etiquetador llenaba el búfer de errores (unos 64 KB) mientras se leía la salida.
 * Si no termina en $segundosMaximos, se para el proceso y se lanza una excepción.
 *
 * @throws RuntimeException si no se puede correr, sale con un código distinto de 0 o tarda demasiado
 */
function salidaDelEtiquetador(string $python, string $carpeta, string $texto, int $segundosMaximos = SEGUNDOS_MAXIMOS_DEL_ETIQUETADOR): string
{
    $variables = getenv();
    $variables['PYTHONUTF8'] = '1';
    $variables['PYTHONIOENCODING'] = 'utf-8';
    $variables['PYTHONDONTWRITEBYTECODE'] = '1';
    $proceso = @proc_open(
        [$python, 'etiquetar.py', '--formato', 'json'],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $tubos,
        $carpeta,
        $variables,
    );
    if (!is_resource($proceso)) {
        throw new RuntimeException("No se pudo correr $python en $carpeta.");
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
            throw new RuntimeException("El etiquetador no terminó en $segundosMaximos s: se paró.");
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
        throw new RuntimeException("El etiquetador salió con código $codigo: " . trim($leidos[2]));
    }
    return $leidos[1];
}

/**
 * Las oraciones que devuelve el etiquetador para un texto.
 *
 * @return list<list<array<string, mixed>>>
 */
function correrEtiquetador(string $python, string $carpeta, string $texto, int $segundosMaximos = SEGUNDOS_MAXIMOS_DEL_ETIQUETADOR): array
{
    try {
        $oraciones = json_decode(salidaDelEtiquetador($python, $carpeta, $texto, $segundosMaximos), true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new RuntimeException('El etiquetador no devolvió JSON: ' . $error->getMessage());
    }
    if (!is_array($oraciones) || !array_is_list($oraciones)) {
        throw new RuntimeException('El etiquetador no devolvió una lista de oraciones.');
    }
    return $oraciones;
}

/** Nombre del etiquetador con la huella de su modelo, para que la nota del revisor diga con qué versión comparó. */
function herramientaDelEtiquetador(string $carpeta): string
{
    $modelo = $carpeta . '/modelo/spa.json.gz';
    if (!is_file($modelo) || !is_file($carpeta . '/etiquetar.py')) {
        throw new RuntimeException("No encuentro el etiquetador en $carpeta (faltan etiquetar.py o modelo/spa.json.gz).");
    }
    return 'etiquetador-pos (modelo spa.json.gz, sha256 ' . substr((string) hash_file('sha256', $modelo), 0, 12) . ')';
}
