<?php

declare(strict_types=1);

/** La hoja de estilo del sitio (citas-pos.css), con los colores y las marcas de datos/estaticos/paleta.json. */

/** Los colores de la tinta y del texto suave de la hoja del sitio, en cada modo (el fondo sale de la paleta). */
const TINTA_CLARA = '#1d1d22';
const TINTA_SUAVE_CLARA = '#55555e';
const TINTA_OSCURA = '#ececf1';
const TINTA_SUAVE_OSCURA = '#a4a4b0';

/** @param array<string, mixed> $paleta */
function hojaDeEstilos(array $paleta): string
{
    $variablesClaro = variablesCss($paleta, 'claro', 'cp', '  ');
    $variablesOscuro = variablesCss($paleta, 'oscuro', 'cp', '    ');
    $coloresPorCategoria = reglasDeColor($paleta, '.citas-pos .w', 'cp', '');
    $marcasPorGrupo = reglasDeMarca($paleta, '.citas-pos .w', '');
    $fondoClaro = $paleta['fondo']['claro'];
    $fondoOscuro = $paleta['fondo']['oscuro'];
    $baseClara = '--cp-fondo: ' . $fondoClaro . '; --cp-tinta: ' . TINTA_CLARA . '; --cp-suave: ' . TINTA_SUAVE_CLARA . ';';
    $baseOscura = '--cp-fondo: ' . $fondoOscuro . '; --cp-tinta: ' . TINTA_OSCURA . '; --cp-suave: ' . TINTA_SUAVE_OSCURA . ';';
    return <<<CSS
/* Generado por citas-pos/bin/render.php desde datos/estaticos/paleta.json. No editar a mano. */
.citas-pos {
  $baseClara
$variablesClaro}
@media (prefers-color-scheme: dark) {
  .citas-pos:not([data-tema="claro"]) {
    $baseOscura
$variablesOscuro  }
}
.citas-pos[data-tema="oscuro"] {
  $baseOscura
$variablesOscuro}
.citas-pos { margin: 0; padding: 16px 20px; border-radius: 8px; background: var(--cp-fondo); color: var(--cp-tinta); }
.citas-pos blockquote { margin: 0; font: 1.375rem/2 Georgia, "Times New Roman", serif; }
.citas-pos blockquote p { margin: 0; }
.citas-pos figcaption { margin-top: 8px; font: 0.8125rem/1.4 system-ui, sans-serif; color: var(--cp-suave); }
.citas-pos .w { color: var(--color); text-decoration: var(--marca, none); text-decoration-thickness: 2px; text-underline-offset: 5px; }
$coloresPorCategoria$marcasPorGrupo
CSS;
}
