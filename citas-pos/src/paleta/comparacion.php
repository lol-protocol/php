<?php

declare(strict_types=1);

/** Las comprobaciones numéricas de la paleta: el contraste contra el fondo y los pares de colores confundibles. */

const UMBRAL_CONTRASTE = 4.5;
const UMBRAL_DELTA_E_NORMAL = 18.0;
const UMBRAL_DELTA_E_DALTONISMO = 10.0;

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
