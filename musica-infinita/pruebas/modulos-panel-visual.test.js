'use strict';

// panel-visual.js se partió en dos módulos (controles y acciones). Son de navegador: se cargan
// en un contexto aislado, en el orden de index.html, y se comprueba que cada uno traiga su
// montaje y que PanelVisual.crear los use.

const test = require('node:test');
const assert = require('node:assert/strict');
const { cargar: cargarModulos } = require('./ayudas/modulos.js');

function cargar() {
  return cargarModulos({}, ['panel-visual-controles', 'panel-visual-acciones', 'panel-visual']);
}

test('cada módulo del panel trae su montaje y PanelVisual expone crear', () => {
  const v = cargar();
  assert.equal(typeof v.PanelVisualControles.montar, 'function');
  assert.equal(typeof v.PanelVisualAcciones.montar, 'function');
  assert.deepEqual(Object.keys(v.PanelVisual), ['crear']);
});

// Los ajustes propios de la MilkDrop se guardan en localStorage. Si no cabe, el panel debe decirlo:
// antes decía «guardado» y al recargar el ajuste ya no estaba.
function montarAcciones(guardado) {
  const dom = require('./ayudas/dom-falso.js').crear();
  const avisos = [];
  const ventana = cargarModulos({
    Almacen: { guardarPresets: () => guardado },
    VisualPuro: {
      validar: (p) => p,
      comoPropio: (p) => p,
      agregarPropio: (lista, p) => lista.concat([p]),
      sinPropio: (lista, nombre) => lista.filter((x) => x.nombre !== nombre),
      PRESETS: [{ nombre: 'Fábrica' }],
    },
    prompt: () => 'Mío',
  }, ['panel-visual-acciones']);
  const vis = { presetsUsuario: [], presetEnUso: () => ({ nombre: 'Mío' }), ponerPreset: () => {}, fijo: false };
  ventana.PanelVisualAcciones.montar({
    app: { avisar: (m) => avisos.push(m), descargar: () => {} },
    $: (id) => dom.documento.getElementById(id),
    vis,
    llenarLista: () => {},
  });
  return { dom, avisos, vis };
}

test('guardar un ajuste propio avisa cuando el navegador no tiene espacio', () => {
  const lleno = montarAcciones(false);
  lleno.dom.registrados('preset-guardar', 'click')[0].fn();
  assert.equal(lleno.vis.presetsUsuario.length, 1, 'el ajuste vale en esta sesión');
  assert.equal(lleno.avisos.length, 1, 'un solo aviso: el segundo taparía al primero');
  assert.match(lleno.avisos[0], /^Ajuste «Mío» guardado\. No se pudo guardar en el navegador/);

  const bien = montarAcciones(true);
  bien.dom.registrados('preset-guardar', 'click')[0].fn();
  assert.deepEqual(bien.avisos, ['Ajuste «Mío» guardado.']);
});
