<?php

declare(strict_types=1);

/**
 * Las variables CSS de color de todas las categorías, una por línea, para un modo («claro» u «oscuro»).
 *
 * @param array<string, mixed> $paleta
 */
function variablesCss(array $paleta, string $modo, string $prefijo, string $sangria): string
{
    $css = '';
    foreach ($paleta['categorias'] as $categoria) {
        $css .= "{$sangria}--{$prefijo}-{$categoria['codigo']}: {$categoria[$modo]};\n";
    }
    return $css;
}

/**
 * Una regla por categoría que enlaza su color con la variable de variablesCss().
 *
 * @param array<string, mixed> $paleta
 */
function reglasDeColor(array $paleta, string $selector, string $prefijo, string $sangria): string
{
    $css = '';
    foreach ($paleta['categorias'] as $categoria) {
        $css .= "{$sangria}{$selector}[data-c=\"{$categoria['codigo']}\"] { --color: var(--{$prefijo}-{$categoria['codigo']}); }\n";
    }
    return $css;
}

/**
 * Una regla por grupo con su marca (el estilo del subrayado).
 *
 * @param array<string, mixed> $paleta
 */
function reglasDeMarca(array $paleta, string $selector, string $sangria): string
{
    $css = '';
    foreach ($paleta['grupos'] as $idGrupo => $grupo) {
        $estilo = ESTILO_DE_MARCA[$grupo['marca']];
        $valor = $estilo === 'none' ? 'none' : "underline $estilo";
        $css .= "{$sangria}{$selector}[data-g=\"{$idGrupo}\"] { --marca: {$valor}; }\n";
    }
    return $css;
}
