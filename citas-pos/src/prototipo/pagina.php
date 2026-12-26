<?php

declare(strict_types=1);

/** Las partes del prototipo (filtros de daltonismo, leyenda y frases de prueba) y su armado. */

/**
 * Los filtros SVG que simulan cada daltonismo, con las mismas matrices de comprobar-paleta.
 *
 * @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía.
 */
function filtrosSvgDeDaltonismo(): string
{
    $filtros = '';
    foreach (DALTONISMO as $id => $tipo) {
        $valores = [];
        foreach ($tipo['matriz'] as $fila) {
            $valores[] = implode(' ', array_map(static fn (float $x): string => (string) $x, $fila)) . ' 0 0';
        }
        $valores[] = '0 0 0 1 0';
        $filtros .= "    <filter id=\"f-$id\" color-interpolation-filters=\"linearRGB\"><feColorMatrix type=\"matrix\" values=\"" . implode(' ', $valores) . "\"/></filter>\n";
    }
    return $filtros;
}

/**
 * La leyenda de categorías, por grupos.
 *
 * @param array<string, mixed> $paleta
 * @param array<string, array<string, mixed>> $categorias
 * @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía.
 */
function leyendaDeGrupos(array $paleta, array $categorias): string
{
    $leyenda = '';
    foreach ($paleta['grupos'] as $idGrupo => $grupo) {
        $leyenda .= '<section class="grupo"><h3>' . escaparHtml($grupo['nombre']) . ' <small>· marca: ' . escaparHtml($grupo['marca']) . "</small></h3>\n<ul>\n";
        foreach ($categorias as $categoria) {
            if ($categoria['grupo'] !== $idGrupo) {
                continue;
            }
            $leyenda .= sprintf(
                "  <li><span class=\"w muestra\" data-c=\"%s\" data-g=\"%s\">Aa</span> <code>%s</code> %s</li>\n",
                escaparHtml($categoria['codigo']),
                escaparHtml($categoria['grupo']),
                escaparHtml($categoria['codigo']),
                escaparHtml($categoria['nombre'])
            );
        }
        $leyenda .= "</ul></section>\n";
    }
    return $leyenda;
}

/**
 * Las frases de prueba, por idioma.
 *
 * @param array<string, mixed> $ejemplos
 * @param array<string, array<string, mixed>> $categorias
 * @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía.
 */
function frasesDePrueba(array $ejemplos, array $categorias): string
{
    $html = '';
    foreach ($ejemplos['ejemplos'] as $grupoDeEjemplos) {
        $html .= '<section class="idioma" lang="' . escaparHtml(langDelGrupoDeEjemplos($grupoDeEjemplos)) . '"><h3 lang="es">' . escaparHtml($grupoDeEjemplos['nombre']) . ' <small>· <code>' . escaparHtml($grupoDeEjemplos['idioma']) . "</code></small></h3>\n";
        foreach ($grupoDeEjemplos['frases'] as $frase) {
            $html .= '<p class="frase" id="' . escaparHtml($frase['id']) . '">';
            $html .= palabrasHtml($categorias, $frase, false, []) . "</p>\n";
        }
        $html .= "</section>\n";
    }
    return $html;
}

/** @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía. */
function generarPrototipo(): string
{
    $paleta = leerPaletaValida();
    $ejemplos = leerEjemplos();
    $categorias = categoriasPorCodigo($paleta);

    return plantillaDelPrototipo([
        'fondoClaro' => $paleta['fondo']['claro'],
        'fondoOscuro' => $paleta['fondo']['oscuro'],
        'tintaClara' => TINTA_CLARA,
        'tintaSuaveClara' => TINTA_SUAVE_CLARA,
        'tintaOscura' => TINTA_OSCURA,
        'tintaSuaveOscura' => TINTA_SUAVE_OSCURA,
        'aviso' => escaparHtml($ejemplos['aviso']),
        'variablesClaro' => variablesCss($paleta, 'claro', 'c', '    '),
        'variablesOscuro' => variablesCss($paleta, 'oscuro', 'c', '    '),
        'colores' => reglasDeColor($paleta, '.w', 'c', '  '),
        'marcas' => reglasDeMarca($paleta, '.w', '  '),
        'filtros' => filtrosSvgDeDaltonismo(),
        'leyenda' => leyendaDeGrupos($paleta, $categorias),
        'frases' => frasesDePrueba($ejemplos, $categorias),
    ]);
}
