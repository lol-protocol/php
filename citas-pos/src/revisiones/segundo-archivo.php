<?php

declare(strict_types=1);

/** El archivo datos/dinamicos/segundo-etiquetador.json: su ruta, su aviso y cómo se escribe (qué se etiqueta, en segundo.php). */

/** @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía. */
const ARCHIVO_SEGUNDO_ETIQUETADOR = DATOS_DINAMICOS . '/segundo-etiquetador.json';

/** @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía. */
const AVISO_SEGUNDO_ETIQUETADOR = 'Generado por citas-pos/bin/segundo-etiquetador.php con el etiquetador de etiquetador-pos/: no se edita a mano. Son las etiquetas de una máquina, no una revisión: el revisor automático las compara con las etiquetas puestas a mano. Las etiquetas a mano no se copian de aquí, o el acuerdo dejaría de medir nada.';

/**
 * El contenido de segundo-etiquetador.json: una frase por línea, para que los cambios se lean bien en git.
 *
 * @param array<string, list<array{string, string}>> $etiquetas
 * @param array<string, list<string>> $contracciones
 * @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía.
 */
function jsonDelSegundoEtiquetador(string $herramienta, array $etiquetas, array $contracciones): string
{
    $cadena = static fn (string $texto): string => json_encode($texto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $bloque = static function (array $porId, callable $valor) use ($cadena): string {
        if ($porId === []) {
            return '{}';
        }
        $lineas = [];
        foreach ($porId as $id => $lista) {
            $lineas[] = '    ' . $cadena((string) $id) . ': [' . implode(', ', array_map($valor, $lista)) . ']';
        }
        return "{\n" . implode(",\n", $lineas) . "\n  }";
    };
    return "{\n"
        . '  "aviso": ' . $cadena(AVISO_SEGUNDO_ETIQUETADOR) . ",\n"
        . '  "herramienta": ' . $cadena($herramienta) . ",\n"
        . '  "etiquetas": ' . $bloque($etiquetas, static fn (array $par): string => '[' . $cadena($par[0]) . ', ' . $cadena($par[1]) . ']') . ",\n"
        . '  "contracciones": ' . $bloque($contracciones, $cadena) . "\n"
        . "}\n";
}

/**
 * Lee el archivo del segundo etiquetador comprobando su forma: «herramienta» (texto) y «etiquetas», un objeto de
 * id => lista de pares [palabra, categoría]. Lo que se edita a mano o se rompe en un merge sale como error con la ruta,
 * no como un aviso de PHP dentro del revisor.
 *
 * @return array<string, mixed>|null null si el archivo no existe (el revisor sigue sin segundo etiquetador)
 * @throws RuntimeException|JsonException si no se puede leer o no tiene esa forma
 * @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía.
 */
function leerSegundoEtiquetador(string $ruta): ?array
{
    if (!is_file($ruta)) {
        return null;
    }
    $segundo = leerJson($ruta);
    $etiquetas = $segundo['etiquetas'] ?? null;
    if (!esTextoNoVacio($segundo['herramienta'] ?? null) || !is_array($etiquetas)) {
        throw new RuntimeException("$ruta debe tener «herramienta» y «etiquetas».");
    }
    foreach ($etiquetas as $id => $pares) {
        if (!sonParesDeEtiqueta($pares)) {
            throw new RuntimeException("$ruta: las etiquetas de «{$id}» no son una lista de pares [palabra, categoría].");
        }
    }
    return $segundo;
}
