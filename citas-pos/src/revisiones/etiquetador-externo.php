<?php

declare(strict_types=1);

/**
 * Correr el etiquetador POS de ../etiquetador-pos/ (Python 3.10 o más, sin dependencias) y leer lo que devuelve. Lo que se
 * hace con su resultado (pasarlo a la forma de citas-pos y guardarlo) está en segundo.php; cómo se corre un proceso con
 * tiempo máximo, en base/proceso.php.
 */

/** @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía. */
const CARPETA_ETIQUETADOR_POR_DEFECTO = RAIZ_PROYECTO . '/../etiquetador-pos';

/**
 * Cuánto se espera al etiquetador por cada frase antes de pararlo (--segundos= en bin/segundo-etiquetador.php).
 *
 * @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía.
 */
const SEGUNDOS_MAXIMOS_DEL_ETIQUETADOR = 120;

/**
 * Corre «python3 etiquetar.py --formato json» en la carpeta del etiquetador, con el texto por la entrada estándar, y
 * devuelve lo que escribió en la salida estándar (el tiempo máximo y los errores, en salidaDeProceso()).
 *
 * @throws RuntimeException si no se puede correr, sale con un código distinto de 0 o tarda demasiado
 * @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía.
 */
function salidaDelEtiquetador(string $python, string $carpeta, string $texto, int $segundosMaximos = SEGUNDOS_MAXIMOS_DEL_ETIQUETADOR): string
{
    $variables = getenv();
    $variables['PYTHONUTF8'] = '1';
    $variables['PYTHONIOENCODING'] = 'utf-8';
    $variables['PYTHONDONTWRITEBYTECODE'] = '1';
    return salidaDeProceso([$python, 'etiquetar.py', '--formato', 'json'], $carpeta, $variables, $texto, $segundosMaximos, 'El etiquetador');
}

/**
 * Las oraciones que devuelve el etiquetador para un texto.
 *
 * @return list<list<array<string, mixed>>>
 * @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía.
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

/**
 * Nombre del etiquetador con la huella de su modelo, para que la nota del revisor diga con qué versión comparó.
 *
 * @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía.
 */
function herramientaDelEtiquetador(string $carpeta): string
{
    $modelo = $carpeta . '/modelo/spa.json.gz';
    if (!is_file($modelo) || !is_file($carpeta . '/etiquetar.py')) {
        throw new RuntimeException("No encuentro el etiquetador en $carpeta (faltan etiquetar.py o modelo/spa.json.gz).");
    }
    return 'etiquetador-pos (modelo spa.json.gz, sha256 ' . substr((string) hash_file('sha256', $modelo), 0, 12) . ')';
}
