<?php

declare(strict_types=1);

/**
 * Comprueba datos/estaticos/paleta.json: las 17 categorías UPOS, el contraste de cada color contra su
 * fondo y qué pares de colores se confunden (a simple vista y con daltonismo).
 *
 *   php citas-pos/bin/comprobar-paleta.php          # informe; falla si hay errores
 *   php citas-pos/bin/comprobar-paleta.php --lista  # además, la lista de pares confundibles
 *
 * Criterios (son una aproximación, no una norma):
 *  - Contraste: WCAG 2.x, mínimo 4,5:1 contra el fondo, en modo claro y en modo oscuro.
 *  - Distancia entre colores: ΔE de CIE76 en CIELAB (la fórmula simple). Con visión normal
 *    todos los pares deben pasar de UMBRAL_DELTA_E_NORMAL.
 *  - Daltonismo: se simula con las matrices de Machado, Oliveira y Fernandes (2009), al 100 %
 *    de severidad, en RGB lineal. Un par de grupos distintos que se confunda no es un error,
 *    porque cada grupo lleva además su propia marca (el estilo del subrayado). Un par del
 *    mismo grupo que se confunda es un aviso: se distingue por la etiqueta y no por el color.
 */

require_once __DIR__ . '/../src/cargar.php';

/** @param list<string> $argv */
function main(array $argv): int
{
    try {
        exigirSoloBanderas($argv, ['--lista']);
        $paleta = leerJson(DATOS_ESTATICOS . '/paleta.json');
    } catch (RuntimeException | InvalidArgumentException $error) {
        avisarError($error->getMessage());
        return 1;
    }
    $mostrarLista = in_array('--lista', $argv, true);
    $categorias = categoriasPorCodigo($paleta);
    $errores = erroresDeEstructuraDePaleta($paleta, $categorias);
    $avisos = [];
    if ($errores !== []) {
        return imprimirInformeDePaleta($errores, $avisos);
    }

    foreach (MODOS_DE_COLOR as $modo) {
        $contraste = comprobarContraste($categorias, $modo, $paleta['fondo'][$modo]);
        $errores = [...$errores, ...$contraste['errores']];
        printf("Modo %-6s contraste mínimo %.2f:1 (%s)\n", $modo, $contraste['peor'][1], $contraste['peor'][0]);

        foreach (formasDeVer() as $nombre => $matriz) {
            $pares = compararPares($categorias, $modo, $nombre, $matriz);
            $errores = [...$errores, ...$pares['errores']];
            $avisos = [...$avisos, ...$pares['avisos']];
            $entreGrupos = count(array_filter($pares['confundidos'], static fn (array $par): bool => !$par[3]));
            printf(
                "  %-14s ΔE mínimo %5.1f (%s/%s); confundibles: %d de grupos distintos (los salva la marca), %d del mismo grupo\n",
                $nombre,
                $pares['minimo'][0],
                $pares['minimo'][1],
                $pares['minimo'][2],
                $entreGrupos,
                count($pares['confundidos']) - $entreGrupos
            );
            if ($mostrarLista) {
                foreach ($pares['confundidos'] as [$codigoA, $codigoB, $distancia, $mismoGrupo]) {
                    printf("      %s ~ %s  ΔE %.1f%s\n", $codigoA, $codigoB, $distancia, $mismoGrupo ? '  (mismo grupo)' : '');
                }
            }
        }
    }
    return imprimirInformeDePaleta($errores, $avisos);
}

exit(main($argv));
