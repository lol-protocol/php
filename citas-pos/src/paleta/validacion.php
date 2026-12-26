<?php

declare(strict_types=1);

/** Las comprobaciones de estructura de datos/estaticos/paleta.json (el contraste y los pares confundibles están en comparacion.php). */

const MODOS_DE_COLOR = ['claro', 'oscuro'];

/** ¿Es un color #rrggbb en minúsculas? Se ancla con \z: «$» también casaría antes de un salto de línea final. */
function esColorHex(mixed $valor): bool
{
    return is_string($valor) && preg_match('/^#[0-9a-f]{6}\z/', $valor) === 1;
}

/**
 * @param array<string, mixed> $paleta
 * @param array<string, array<string, mixed>> $categorias por código UPOS
 * @return list<string>
 */
function erroresDeEstructuraDePaleta(array $paleta, array $categorias): array
{
    $errores = [];
    $faltan = array_diff(UPOS, array_keys($categorias));
    $sobran = array_diff(array_keys($categorias), UPOS);
    if ($faltan !== [] || $sobran !== [] || count($paleta['categorias']) !== count(UPOS)) {
        $errores[] = 'Las categorías no son las 17 de UPOS (faltan: ' . implode(' ', $faltan) . '; sobran: ' . implode(' ', $sobran) . ').';
    }
    foreach (MODOS_DE_COLOR as $modo) {
        if (!esColorHex($paleta['fondo'][$modo])) {
            $errores[] = "El fondo $modo no es #rrggbb en minúsculas.";
        }
    }
    $gruposPorMarca = [];
    foreach ($paleta['grupos'] as $idGrupo => $grupo) {
        if (!isset(ESTILO_DE_MARCA[$grupo['marca']])) {
            $errores[] = "El grupo $idGrupo usa la marca desconocida «{$grupo['marca']}» (debe ser " . implode(', ', array_keys(ESTILO_DE_MARCA)) . ').';
        }
        if (isset($gruposPorMarca[$grupo['marca']])) {
            $errores[] = "Los grupos {$gruposPorMarca[$grupo['marca']]} y $idGrupo comparten la marca {$grupo['marca']}: no se distinguirían sin color.";
        }
        $gruposPorMarca[$grupo['marca']] = $idGrupo;
    }
    foreach ($categorias as $codigo => $categoria) {
        if (!isset($paleta['grupos'][$categoria['grupo']])) {
            $errores[] = "$codigo: grupo desconocido {$categoria['grupo']}.";
        }
        foreach (MODOS_DE_COLOR as $modo) {
            if (!esColorHex($categoria[$modo] ?? null)) {
                $errores[] = "$codigo: el color $modo no es #rrggbb en minúsculas.";
            }
        }
    }
    return $errores;
}

/**
 * Lo que lee quien genera algo a partir de la paleta: la forma de leerPaleta() y, además, sin errores de estructura.
 *
 * @return array<string, mixed>
 * @throws RuntimeException|JsonException si no se puede leer o bin/comprobar-paleta.php la rechazaría
 */
function leerPaletaValida(): array
{
    $paleta = leerPaleta();
    $errores = erroresDeEstructuraDePaleta($paleta, categoriasPorCodigo($paleta));
    if ($errores !== []) {
        throw new RuntimeException('datos/estaticos/paleta.json no pasa bin/comprobar-paleta.php: ' . $errores[0] . (count($errores) > 1 ? ' (y ' . (count($errores) - 1) . ' más)' : ''));
    }
    return $paleta;
}

/**
 * Imprime los errores y avisos y devuelve el código de salida.
 *
 * @param list<string> $errores
 * @param list<string> $avisos
 */
function imprimirInformeDePaleta(array $errores, array $avisos): int
{
    foreach (array_unique($avisos) as $aviso) {
        echo "AVISO  $aviso\n";
    }
    foreach ($errores as $error) {
        echo "ERROR  $error\n";
    }
    echo $errores === [] ? "Paleta correcta.\n" : count($errores) . " error(es).\n";
    return $errores === [] ? 0 : 1;
}
