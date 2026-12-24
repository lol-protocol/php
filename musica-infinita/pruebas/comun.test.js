'use strict';

// comun.js: acotar, pasar a bytes y leer un archivo que puede venir dañado.

const test = require('node:test');
const assert = require('node:assert/strict');
const C = require('../js/comun.js');

test('acotar deja el número dentro de los límites', () => {
  assert.deepEqual([-1, 0.5, 9].map((x) => C.acotar(x, 0, 1)), [0, 0.5, 1]);
});

test('aBytes acepta un ArrayBuffer o cualquier vista, sin copiar, y rechaza lo demás', () => {
  const b = new Uint8Array([1, 2, 3, 4]);
  assert.equal(C.aBytes(b), b);
  assert.deepEqual(Array.from(C.aBytes(b.buffer)), [1, 2, 3, 4]);
  assert.deepEqual(Array.from(C.aBytes(new DataView(b.buffer, 1, 2))), [2, 3]);
  for (const x of ['texto', null, undefined, {}]) assert.throws(() => C.aBytes(x), /Se esperaba un ArrayBuffer/);
});

test('leerArchivo traduce los fallos internos y deja pasar los errores con mensaje propio', () => {
  const leer = (f) => C.leerArchivo(new Uint8Array(2), f, 'El archivo está dañado');
  assert.equal(leer((b) => b.length), 2);
  assert.throws(() => leer((b) => new DataView(b.buffer).getUint32(0)), (e) => e.message === 'El archivo está dañado' && e.cause instanceof RangeError);
  assert.throws(() => leer(() => { throw new Error('No es un MIDI'); }), /^Error: No es un MIDI$/);
});

test('el canal de la batería es el 10 de General MIDI, contado desde 0', () => {
  assert.equal(C.CANAL_BATERIA, 9);
});

test('limpiarTexto quita lo que no se debe mostrar, recorta y usa el texto por omisión si no queda nada', () => {
  assert.equal(C.limpiarTexto('  <b>Mi\u0000 lista</b>\n ', 60), 'bMi lista/b');
  assert.equal(C.limpiarTexto('abcdef', 3), 'abc');
  assert.deepEqual([null, undefined, '', ' <> '].map((x) => C.limpiarTexto(x, 9, 'Sin nombre')), Array(4).fill('Sin nombre'));
  assert.equal(C.limpiarTexto(null, 9), '');
});
