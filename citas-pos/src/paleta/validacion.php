<?php

declare(strict_types=1);

/** Las comprobaciones de datos/estaticos/paleta.json: estructura, contraste y pares de colores confundibles. */

const UMBRAL_CONTRASTE = 4.5;
const UMBRAL_DELTA_E_NORMAL = 18.0;
const UMBRAL_DELTA_E_DALTONISMO = 10.0;
const MODOS_DE_COLOR = ['claro', 'oscuro'];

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
        if (!preg_match('/^#[0-9a-f]{6}\z/', $paleta['fondo'][$modo])) {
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
            if (!preg_match('/^#[0-9a-f]{6}\z/', $categoria[$modo] ?? '')) {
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
 * El peor contraste de las categorías contra el fondo del modo.
 *
 * @param array<string, array<string, mixed>> $categorias
 * @return array{peor: array{string, float}, errores: list<string>}
 */
function comprobarContraste(array $categorias, string $modo, string $fondo): array
{
    $errores = [];
    $peor = ['', 99.0];
    foreach ($categorias as $codigo => $categoria) {
        $razon = contraste($categoria[$modo], $fondo);
        if ($razon < $peor[1]) {
            $peor = [$codigo, $razon];
        }
        if ($razon < UMBRAL_CONTRASTE) {
            $errores[] = sprintf('%s en modo %s: contraste %.2f:1 contra %s (mínimo %.1f).', $codigo, $modo, $razon, $fondo, UMBRAL_CONTRASTE);
        }
    }
    return ['peor' => $peor, 'errores' => $errores];
}

/**
 * Las formas de ver que se comparan: la visión normal (sin matriz) y cada tipo de daltonismo.
 *
 * @return array<string, array<int, array<int, float>>|null>
 */
function formasDeVer(): array
{
    $formas = ['visión normal' => null];
    foreach (DALTONISMO as $tipo) {
        $formas[mb_strtolower($tipo['nombre'])] = $tipo['matriz'];
    }
    return $formas;
}

/**
 * Compara todos los pares de categorías en un modo y con una forma de ver.
 *
 * @param array<string, array<string, mixed>> $categorias
 * @param array<int, array<int, float>>|null $matriz null = visión normal
 * @return array{minimo: array{float, string, string}, confundidos: list<array{string, string, float, bool}>, errores: list<string>, avisos: list<string>}
 */
function compararPares(array $categorias, string $modo, string $nombreDeVision, ?array $matriz): array
{
    $errores = [];
    $avisos = [];
    $confundidos = [];
    $minimo = [999.0, '', ''];
    $codigos = array_keys($categorias);
    foreach ($codigos as $posicion => $codigoA) {
        foreach (array_slice($codigos, $posicion + 1) as $codigoB) {
            $colorA = rgbLineal($categorias[$codigoA][$modo]);
            $colorB = rgbLineal($categorias[$codigoB][$modo]);
            if ($matriz !== null) {
                $colorA = simularDaltonismo($colorA, $matriz);
                $colorB = simularDaltonismo($colorB, $matriz);
            }
            $distancia = deltaE(aLab($colorA), aLab($colorB));
            if ($distancia < $minimo[0]) {
                $minimo = [$distancia, $codigoA, $codigoB];
            }
            $mismoGrupo = $categorias[$codigoA]['grupo'] === $categorias[$codigoB]['grupo'];
            if ($matriz === null && $distancia < UMBRAL_DELTA_E_NORMAL) {
                $errores[] = sprintf('%s y %s en modo %s se parecen demasiado a simple vista (ΔE %.1f, mínimo %.0f).', $codigoA, $codigoB, $modo, $distancia, UMBRAL_DELTA_E_NORMAL);
            } elseif ($matriz !== null && $distancia < UMBRAL_DELTA_E_DALTONISMO) {
                $confundidos[] = [$codigoA, $codigoB, $distancia, $mismoGrupo];
                if ($mismoGrupo) {
                    $avisos[] = sprintf('%s y %s (mismo grupo) se confunden con %s en modo %s (ΔE %.1f): se distinguen por la etiqueta, no por el color.', $codigoA, $codigoB, $nombreDeVision, $modo, $distancia);
                }
            }
        }
    }
    return ['minimo' => $minimo, 'confundidos' => $confundidos, 'errores' => $errores, 'avisos' => $avisos];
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
