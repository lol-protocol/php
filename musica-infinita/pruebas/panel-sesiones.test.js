'use strict';

// js/panel-sesiones.js es de navegador: se carga en un contexto aislado con un DOM falso
// para probar el reproductor de listas (arrancar, parar, fallar, borrar la lista que suena).

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

function leer(nombre) {
  return fs.readFileSync(path.join(__dirname, '..', 'js', nombre + '.js'), 'utf8');
}

function elementoFalso() {
  const el = { oyentes: {}, textContent: '', value: '', checked: false, disabled: false, open: false, className: '', title: '' };
  el.addEventListener = (t, f) => (el.oyentes[t] = (el.oyentes[t] || []).concat([f]));
  el.click = () => (el.oyentes.click || []).forEach((f) => f({ target: el }));
  el.append = () => {};
  return el;
}

/** Un panel con dos MIDI en la lista «L»; `tocarMidi` lo controla cada prueba. */
function montar(tocarMidi) {
  const elementos = {};
  const ventana = {
    document: { createElement: elementoFalso },
    confirm: () => true,
    prompt: () => 'x',
    Almacen: {
      cargarSesiones: () => ({ listas: [{ id: 'l1', nombre: 'L', modo: 'orden', repetir: false, items: [{ tipo: 'midi', ref: 'm1' }, { tipo: 'midi', ref: 'm2' }] }] }),
      guardarSesiones: () => true,
      cargarPresets: () => [],
    },
    Planificador: {},
    Generador: { ESTILOS: {}, VERSION: 1 },
  };
  ventana.window = ventana;
  const ctx = vm.createContext(ventana);
  vm.runInContext(leer('utilidades'), ctx);
  for (const modulo of ['visual-puro-ajustes', 'visual-puro-particulas', 'visual-puro-notas', 'visual-puro-forma3d', 'visual-puro-espectro', 'visual-puro']) vm.runInContext(leer(modulo), ctx);
  // sesiones.js se parte en módulos: se cargan en el orden de index.html
  for (const modulo of ['sesiones-saneado', 'sesiones-favoritos', 'sesiones-historial', 'sesiones-listas', 'sesiones-archivo', 'sesiones']) {
    vm.runInContext(leer(modulo), ctx);
  }
  // el panel se parte en módulos: se cargan en el orden de index.html
  for (const modulo of ['panel-sesiones-ayudas', 'panel-sesiones-favoritos', 'panel-sesiones-historial', 'panel-sesiones-listas', 'panel-sesiones-reproductor', 'panel-sesiones-archivo', 'panel-sesiones']) {
    vm.runInContext(leer(modulo), ctx);
  }
  const avisos = [];
  const estado = {
    canciones: [{ id: 'm1', nombre: 'Uno', midi: {} }, { id: 'm2', nombre: 'Dos', midi: {} }],
    ctx: { currentTime: 0 },
    modo: 'infinito',
  };
  const panel = ventana.PanelSesiones.crear({
    $: (id) => elementos[id] || (elementos[id] = elementoFalso()),
    estado,
    avisar: (t) => avisos.push(t),
    descargar() {},
    configuracionActual: () => null,
    aplicarConfiguracion: async () => ({ faltan: [] }),
    tocarMidi,
    volverAInfinito() {},
    ajustesApp: () => ({}),
    aplicarAjustesApp() {},
    agregarMidiImportado: async () => false,
    refrescarBiblioteca() {},
    estilos: [],
    modos: [],
  });
  return { panel, el: (id) => elementos[id], avisos };
}

const esperar = () => new Promise((r) => setTimeout(r, 0));

function pendiente() {
  let resolver;
  let rechazar;
  const p = new Promise((res, rej) => { resolver = res; rechazar = rej; });
  return { p, resolver, rechazar };
}

test('parar y volver a tocar mientras arranca un elemento: el arranque viejo no toca la reproducción nueva', async () => {
  const esperas = [pendiente(), pendiente()];
  let llamadas = 0;
  const { panel, el } = montar(() => esperas[llamadas++].p);
  el('lista-tocar').click();
  await esperar();
  el('lista-parar').click();
  el('lista-tocar').click();
  await esperar();
  assert.equal(llamadas, 2);
  const nueva = panel.lista();
  assert.equal(nueva.ocupado, true);
  esperas[0].resolver(); // termina el arranque viejo
  await esperar();
  assert.equal(panel.lista(), nueva);
  assert.equal(nueva.ocupado, true, 'la reproducción nueva sigue arrancando: no se la puede marcar libre');
  assert.equal(nueva.midiId, 'm1');
  esperas[1].resolver();
  await esperar();
  assert.equal(nueva.ocupado, false);
});

test('si un elemento no arranca, la lista salta al siguiente en vez de quedarse parada', async () => {
  let llamadas = 0;
  const { panel, el, avisos } = montar(async () => {
    if (llamadas++ === 0) throw new Error('sin audio');
  });
  el('lista-tocar').click();
  await esperar();
  await esperar();
  assert.equal(llamadas, 2);
  assert.equal(panel.lista().indice, 1);
  assert.equal(panel.lista().ocupado, false);
  assert.ok(avisos.some((a) => /se saltaron/.test(a)));
});

test('borrar la lista que suena limpia el texto de estado', async () => {
  const { el } = montar(async () => {});
  el('lista-tocar').click();
  await esperar();
  assert.match(el('lista-estado').textContent, /Lista «L»/);
  el('lista-borrar').click();
  assert.equal(el('lista-estado').textContent, '');
});
