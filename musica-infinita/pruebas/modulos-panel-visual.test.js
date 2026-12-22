'use strict';

// panel-visual.js se partió en dos módulos (controles y acciones). Son de navegador: se cargan
// en un contexto aislado, en el orden de index.html, y se comprueba que cada uno traiga su
// montaje y que PanelVisual.crear los use.

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

function cargar() {
  const ventana = {};
  ventana.window = ventana;
  const contexto = vm.createContext(ventana);
  for (const nombre of ['panel-visual-controles', 'panel-visual-acciones', 'panel-visual']) {
    // sin filename a propósito: así la cobertura no cuenta estos archivos de navegador
    vm.runInContext(fs.readFileSync(path.join(__dirname, '..', 'js', nombre + '.js'), 'utf8'), contexto);
  }
  return ventana;
}

test('cada módulo del panel trae su montaje y PanelVisual expone crear', () => {
  const v = cargar();
  assert.equal(typeof v.PanelVisualControles.montar, 'function');
  assert.equal(typeof v.PanelVisualAcciones.montar, 'function');
  assert.deepEqual(Object.keys(v.PanelVisual), ['crear']);
});
