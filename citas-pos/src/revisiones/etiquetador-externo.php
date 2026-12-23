<?php

declare(strict_types=1);

/**
 * Correr el etiquetador POS de ../etiquetador-pos/ (Python 3.10 o más, sin dependencias) y leer lo que devuelve. Lo que se
 * hace con su resultado (pasarlo a la forma de citas-pos y guardarlo) está en segundo.php.
 */

const CARPETA_ETIQUETADOR_POR_DEFECTO = RAIZ_PROYECTO . '/../etiquetador-pos';

/**
 * Corre «python3 etiquetar.py --formato json» en la carpeta del etiquetador, con el texto por la entrada estándar, y
 * devuelve lo que escribió en la salida estándar.
 */
function salidaDelEtiquetador(string $python, string $carpeta, string $texto): string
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
    fwrite($tubos[0], $texto);
    fclose($tubos[0]);
    $salida = (string) stream_get_contents($tubos[1]);
    $errores = (string) stream_get_contents($tubos[2]);
    fclose($tubos[1]);
    fclose($tubos[2]);
    $codigo = proc_close($proceso);
    if ($codigo !== 0) {
        throw new RuntimeException("El etiquetador salió con código $codigo: " . trim($errores));
    }
    return $salida;
}

/**
 * Las oraciones que devuelve el etiquetador para un texto.
 *
 * @return list<list<array<string, mixed>>>
 */
function correrEtiquetador(string $python, string $carpeta, string $texto): array
{
    try {
        $oraciones = json_decode(salidaDelEtiquetador($python, $carpeta, $texto), true, 512, JSON_THROW_ON_ERROR);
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
