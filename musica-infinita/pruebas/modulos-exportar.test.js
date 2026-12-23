'use strict';

// exportar.js se partió en dos módulos (grabación en vivo y exportación a archivo). Son de
// navegador: se cargan en un contexto aislado, en el orden de index.html, y se comprueba que
// Exportador.crear junte las acciones de los dos.

const test = require('node:test');
const assert = require('node:assert/strict');
const { cargar: cargarModulos } = require('./ayudas/modulos.js');

function cargar() {
  return cargarModulos({}, ['comun', 'exportar-grabacion', 'exportar-archivo', 'exportar']);
}

const app = { estado: {}, $() {}, avisar() {}, alternar() {}, iniciarAudio() {}, crearGenerador() {}, semillaActual() {}, descargar() {} };

test('cada módulo de exportar trae sus acciones', () => {
  const v = cargar();
  assert.deepEqual(Object.keys(v.ExportarGrabacion.crear(app)), ['alternarGrabacion']);
  assert.deepEqual(Object.keys(v.ExportarArchivo.crear(app)).sort(), ['exportar', 'exportarAudio']);
});

test('Exportador.crear junta las acciones de los dos módulos', () => {
  const acciones = cargar().Exportador.crear(app);
  assert.deepEqual(Object.keys(acciones).sort(), ['alternarGrabacion', 'exportar', 'exportarAudio']);
  for (const f of Object.values(acciones)) assert.equal(typeof f, 'function');
});
