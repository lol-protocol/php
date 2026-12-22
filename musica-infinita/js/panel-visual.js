/*
 * El panel de los ajustes de la MilkDrop: elegir uno, editar cada parámetro en vivo,
 * guardar los propios, borrarlos, exportarlos a un JSON e importar los de otra persona, y
 * fijarlos para que no cambien solos al empezar cada sección. Solo navegador.
 *
 * PanelVisual.crear(app, vis) recibe lo que necesita de la aplicación ($, avisar,
 * descargar) y el visualizador.
 *
 * El código vive en panel-visual-controles.js y panel-visual-acciones.js; este archivo crea el
 * espacio que comparten y los monta.
 */
(function (raiz) {
  'use strict';

  const VP = raiz.VisualPuro;
  const Al = raiz.Almacen;

  function crear(app, vis) {
    const $ = app.$;
    const caja = $('panel-visual');
    const sel = $('preset');
    const controles = $('preset-controles');
    vis.presetsUsuario = Al.cargarPresets().map(VP.validar).filter(Boolean);

    // el espacio que comparten los módulos del panel
    const espacio = { app: app, $: $, vis: vis, sel: sel, controles: controles };
    raiz.PanelVisualControles.montar(espacio);
    raiz.PanelVisualAcciones.montar(espacio);

    // los cambios automáticos (al empezar cada sección) se reflejan en el panel
    vis.alCambiarPreset = espacio.mostrarValores;
    espacio.llenarLista();
    caja.hidden = false;
    return { actualizar: espacio.llenarLista };
  }

  raiz.PanelVisual = { crear: crear };
})(window);
