'use strict';

// pintarLista (app-biblioteca.js) arma la lista de canciones del panel: casilla de uso, nombre, datos,
// elección de pista de melodía, «tal cual» y quitar. Solo corre en el navegador, así que se carga en un
// contexto aislado con el DOM falso (pruebas/ayudas/dom-falso.js) y el análisis de verdad. Se anota todo
// lo que se crea y se escribe, se disparan todos los escuchas, y un hash resume el registro. Si se
// reordena el código y el hash no cambia, la lista hace lo mismo. Si cambias a propósito cómo es la
// lista, el hash cambia: actualízalo.

const test = require('node:test');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const { cargar } = require('./ayudas/modulos.js');
const DomFalso = require('./ayudas/dom-falso.js');
const M = require('../js/midi.js');
const A = require('../js/analisis.js');
const E = require('../js/ejemplos.js');
const T = require('../js/teoria.js');

async function trazar() {
  const dom = DomFalso.crear();
  const r = dom.registro;
  const cancion = (ej, extra) => {
    const bytes = E.aMidi(ej);
    const midi = M.leer(bytes);
    return Object.assign({ id: 'ejemplo:' + ej.id, nombre: ej.nombre, origen: 'ejemplo', activo: true, bytes: bytes, midi: midi, candidatas: A.candidatas(midi), pistaElegida: null, analisis: A.analizar(midi, ej.nombre) }, extra);
  };
  const [a, b, c] = E.EJEMPLOS;
  const estado = {
    canciones: [
      cancion(a),
      cancion(b, { activo: false, pistaElegida: null }),
      cancion(c, { id: 'propio:1', origen: 'propio', nombre: 'Mía' }),
      { id: 'propio:2', nombre: 'Rota', origen: 'propio', activo: true, error: 'archivo dañado' },
      { id: 'propio:3', nombre: 'Sin melodía', origen: 'propio', activo: true, midi: {}, analisis: null },
    ],
    pistas: {},
    midiActual: null,
    alBiblioteca: () => r.push('alBiblioteca()'),
  };
  estado.midiActual = estado.canciones[0];
  const borrados = [];
  const ventana = {
    document: dom.documento,
    confirm: (t) => { r.push('confirm(' + t + ')'); return borrados.length === 0 ? (borrados.push('no'), false) : true; },
    MidiArchivo: M, Analisis: A, Teoria: T, Ejemplos: E,
    Almacen: { BD: { borrarMidi: async (id) => r.push('borrarMidi(' + id + ')'), guardarMidi: async () => {} }, guardarPistas: () => r.push('guardarPistas()'), guardarApagados: () => r.push('guardarApagados()') },
    AppMusica: {
      $: dom.documento.getElementById,
      estado: estado,
      actualizarGenerador: () => r.push('actualizarGenerador()'),
      tocarMidi: (x) => r.push('tocarMidi(' + x.id + ')'),
      avisar: (t) => r.push('avisar(' + t + ')'),
    },
  };
  cargar(ventana, ['dom', 'app-biblioteca', 'app-lista']);

  const AM = ventana.AppMusica;
  r.push('=== pintar');
  AM.pintarLista();
  const botones = dom.creados.filter((e) => e.textContent === '▶ tal cual');
  const casillas = dom.creados.filter((e) => e.type === 'checkbox');
  const selectores = dom.creados.filter((e) => e.className === 'pista');
  r.push('creados: casillas=' + casillas.length + ' botones=' + botones.length + ' selectores=' + selectores.length);
  casillas[0].checked = false;
  r.push('>>> casilla 0 desactivada');
  dom.registrados(casillas[0].nombre, 'change')[0].fn({});
  casillas[1].checked = true;
  r.push('>>> casilla 1 activada');
  dom.registrados(casillas[1].nombre, 'change')[0].fn({});
  for (const bt of botones) { r.push('>>> tal cual ' + bt.nombre + ' disabled=' + bt.disabled); dom.registrados(bt.nombre, 'click')[0].fn({}); }
  for (const sel of selectores) {
    for (const v of ['', 'no-existe']) { sel.value = v; r.push('>>> pista ' + sel.nombre + ' = ' + JSON.stringify(v)); dom.registrados(sel.nombre, 'change')[0].fn({}); }
  }
  const borrar = dom.creados.filter((e) => e.textContent === '✕');
  r.push('botones de quitar: ' + borrar.length);
  for (const k of [0, 0]) {
    const bt = dom.creados.filter((e) => e.textContent === '✕')[k];
    r.push('>>> quitar ' + bt.nombre);
    await dom.registrados(bt.nombre, 'click')[0].fn({});
  }
  r.push('canciones al final: ' + estado.canciones.map((x) => x.id).join(','));
  r.push('=== pintar otra vez');
  AM.pintarLista();
  return { registro: r, creados: dom.creados.length, selectores: selectores.length };
}

const resumen = (registro) => crypto.createHash('sha256').update(registro.join('\n')).digest('hex').slice(0, 16);

test('la lista de canciones de la biblioteca no cambia (hash de referencia)', async () => {
  const a = await trazar();
  assert.equal(resumen((await trazar()).registro), resumen(a.registro), 'dos pasadas iguales dan el mismo registro');
  assert.ok(a.registro.length > 100, 'el registro es muy corto: ' + a.registro.length);
  assert.equal(resumen(a.registro), '0773768a853e3f52');
});

test('la lista tiene una fila por canción, con selector solo si hay dos pistas candidatas, y avisa de lo que falla', async () => {
  const t = await trazar();
  const r = t.registro.join('\n');
  assert.ok(t.selectores > 0, 'alguna canción tiene dos pistas candidatas');
  assert.match(r, /no se pudo leer/);
  assert.match(r, /sin melodía/);
  assert.match(r, /confirm\(¿Quitar «Mía» de la biblioteca de este navegador\?\)/);
  assert.match(r, /borrarMidi\(propio:1\)/);
  assert.match(r, /canciones al final: ejemplo:[^,]+,ejemplo:[^,]+,propio:2,propio:3/);
});
