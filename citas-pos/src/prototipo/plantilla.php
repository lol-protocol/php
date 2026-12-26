<?php

declare(strict_types=1);

/**
 * La página del prototipo: el marco HTML con sus estilos y su script, con los huecos que llena generarPrototipo().
 *
 * @param array<string, string> $partes fondoClaro, fondoOscuro, tintaClara, tintaSuaveClara, tintaOscura, tintaSuaveOscura, aviso, variablesClaro, variablesOscuro, colores,
 *        marcas, filtros, leyenda y frases (todo ya escapado)
 * @deprecated desde 2026-12-26: candidato a prescindible (decisión de la persona). Se conserva como referencia y la CI lo sigue comprobando, pero no se amplía.
 */
function plantillaDelPrototipo(array $partes): string
{
    return <<<HTML
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title>Prototipo de la paleta</title>
<!-- Generado por citas-pos/bin/prototipo.php desde datos/estaticos/paleta.json y datos/estaticos/ejemplos.json. No editar a mano. -->
<style>
  :root {
    --fondo: {$partes['fondoClaro']}; --tinta: {$partes['tintaClara']}; --suave: {$partes['tintaSuaveClara']}; --borde: #d9d6cf; --panel: #f3f1ec;
{$partes['variablesClaro']}  }
  @media (prefers-color-scheme: dark) {
    :root:not([data-tema="claro"]) {
      --fondo: {$partes['fondoOscuro']}; --tinta: {$partes['tintaOscura']}; --suave: {$partes['tintaSuaveOscura']}; --borde: #34353f; --panel: #1d1e25;
{$partes['variablesOscuro']}    }
  }
  :root[data-tema="oscuro"] {
    --fondo: {$partes['fondoOscuro']}; --tinta: {$partes['tintaOscura']}; --suave: {$partes['tintaSuaveOscura']}; --borde: #34353f; --panel: #1d1e25;
{$partes['variablesOscuro']}  }
  * { box-sizing: border-box; }
  body { margin: 0; background: var(--fondo); color: var(--tinta); font: 16px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif; }
  main { max-width: 52rem; margin: 0 auto; padding: 24px 16px 64px; }
  h1 { font-size: 1.5rem; margin: 0 0 4px; }
  h2 { font-size: 1.15rem; margin: 32px 0 8px; }
  h3 { font-size: 1rem; margin: 16px 0 6px; }
  small { color: var(--suave); font-weight: 400; }
  code { font: 0.85em ui-monospace, SFMono-Regular, Menlo, monospace; }
  .aviso { background: var(--panel); border: 1px solid var(--borde); border-radius: 8px; padding: 10px 14px; color: var(--suave); }
  .controles { display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: 10px; margin: 16px 0; }
  .controles label { display: grid; gap: 4px; font-size: 0.85rem; color: var(--suave); }
  .controles select { font: inherit; padding: 6px 8px; color: var(--tinta); background: var(--panel); border: 1px solid var(--borde); border-radius: 6px; }
  .w { color: var(--color); text-decoration: var(--marca, none); text-decoration-thickness: 2px; text-underline-offset: 5px; }
{$partes['colores']}{$partes['marcas']}  [data-marcas="color"] .w { text-decoration: none; }
  [data-marcas="marca"] .w { color: var(--tinta); }
  [data-etiquetas="si"] .w:not(.muestra):not([data-c="PUNCT"])::after { content: attr(data-c); display: inline-block; font: 600 0.5em ui-monospace, Menlo, monospace; letter-spacing: 0.03em; margin-left: 0.2em; vertical-align: sub; color: var(--suave); }
  .frase { font-size: 1.5rem; line-height: 2.1; margin: 4px 0 10px; }
  .grupo ul { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); gap: 4px 16px; }
  .grupo li { font-size: 0.95rem; }
  .muestra { font-size: 1.25rem; font-weight: 700; display: inline-block; min-width: 1.8rem; }
  [data-vision="protanopia"] #demo { filter: url(#f-protanopia); }
  [data-vision="deuteranopia"] #demo { filter: url(#f-deuteranopia); }
  [data-vision="tritanopia"] #demo { filter: url(#f-tritanopia); }
  footer { margin-top: 32px; color: var(--suave); font-size: 0.85rem; }
</style>
</head>
<body data-vision="normal" data-marcas="ambas" data-etiquetas="no">
<svg width="0" height="0" aria-hidden="true" focusable="false" style="position:absolute">
  <defs>
{$partes['filtros']}  </defs>
</svg>
<main>
  <h1>Prototipo de la paleta</h1>
  <p class="aviso">{$partes['aviso']}</p>

  <div class="controles">
    <label>Tema
      <select id="tema"><option value="auto">Según el sistema</option><option value="claro">Claro</option><option value="oscuro">Oscuro</option></select>
    </label>
    <label>Visión
      <select id="vision"><option value="normal">Normal</option><option value="protanopia">Protanopía</option><option value="deuteranopia">Deuteranopía</option><option value="tritanopia">Tritanopía</option></select>
    </label>
    <label>Cómo se distinguen
      <select id="marcas"><option value="ambas">Color y marca</option><option value="color">Solo color</option><option value="marca">Solo marca</option></select>
    </label>
    <label>Categoría junto a cada palabra
      <select id="etiquetas"><option value="no">No</option><option value="si">Sí</option></select>
    </label>
  </div>

  <div id="demo">
    <h2>Leyenda</h2>
    {$partes['leyenda']}
    <h2>Frases de prueba</h2>
    {$partes['frases']}
  </div>

  <footer>
    La «marca» es el estilo del subrayado, que cambia por grupo: así una persona que no distingue ciertos colores aún separa los grupos. Dentro de un grupo, hay pares que algunas visiones confunden; ahí ayuda activar la categoría junto a cada palabra. La simulación de daltonismo es aproximada y no sustituye a probar con personas.
  </footer>
</main>
<script>
  (function () {
    var raiz = document.documentElement, cuerpo = document.body;
    function enlazar(id, aplicar) {
      var el = document.getElementById(id);
      el.addEventListener('change', function () { aplicar(el.value); });
    }
    enlazar('tema', function (v) { if (v === 'auto') { raiz.removeAttribute('data-tema'); } else { raiz.setAttribute('data-tema', v); } });
    enlazar('vision', function (v) { cuerpo.setAttribute('data-vision', v); });
    enlazar('marcas', function (v) { cuerpo.setAttribute('data-marcas', v); });
    enlazar('etiquetas', function (v) { cuerpo.setAttribute('data-etiquetas', v); });
  })();
</script>
</body>
</html>

HTML;
}
