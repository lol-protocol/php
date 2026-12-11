<?php

declare(strict_types=1);

/** Las partes del prototipo (filtros de daltonismo, leyenda y frases de prueba) y su armado. */

/** Los filtros SVG que simulan cada daltonismo, con las mismas matrices de comprobar-paleta. */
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
 */
function frasesDePrueba(array $ejemplos, array $categorias): string
{
    $html = '';
    foreach ($ejemplos['ejemplos'] as $grupoDeEjemplos) {
        if (!esLangValido((string) $grupoDeEjemplos['html'])) {
            throw new RuntimeException('datos/estaticos/ejemplos.json: «' . $grupoDeEjemplos['html'] . '» no es un valor válido para lang (por ejemplo es, o zh-Hans).');
        }
        $html .= '<section class="idioma" lang="' . escaparHtml($grupoDeEjemplos['html']) . '"><h3 lang="es">' . escaparHtml($grupoDeEjemplos['nombre']) . ' <small>· <code>' . escaparHtml($grupoDeEjemplos['idioma']) . "</code></small></h3>\n";
        foreach ($grupoDeEjemplos['frases'] as $frase) {
            $html .= '<p class="frase" id="' . escaparHtml($frase['id']) . '">';
            foreach (piezasDeFrase($categorias, $frase['id'], $frase['texto'], $frase['palabras']) as $pieza) {
                if ($pieza['categoria'] === null) {
                    $html .= escaparHtml($pieza['texto']);
                    continue;
                }
                $html .= sprintf(
                    '<span class="w" data-c="%s" data-g="%s" title="%s · %s">%s</span>',
                    escaparHtml($pieza['codigo']),
                    escaparHtml($pieza['categoria']['grupo']),
                    escaparHtml($pieza['codigo']),
                    escaparHtml($pieza['categoria']['nombre']),
                    escaparHtml($pieza['texto'])
                );
            }
            $html .= "</p>\n";
        }
        $html .= "</section>\n";
    }
    return $html;
}

function generarPrototipo(): string
{
    $paleta = leerJson(DATOS_ESTATICOS . '/paleta.json');
    $ejemplos = leerJson(DATOS_ESTATICOS . '/ejemplos.json');
    $categorias = categoriasPorCodigo($paleta);

    return plantillaDelPrototipo([
        'fondoClaro' => $paleta['fondo']['claro'],
        'fondoOscuro' => $paleta['fondo']['oscuro'],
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
