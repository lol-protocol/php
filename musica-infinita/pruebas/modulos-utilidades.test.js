'use strict';

// utilidades.js reúne lo que antes estaba repetido en varios módulos (acotar en tres, aBytes en
// dos) y el canal MIDI de la batería, que andaba suelto como un 9 en una decena de sitios.

const test = require('node:test');
const assert = require('node:assert/strict');

const { acotar, aBytes, CANAL_BATERIA } = require('../js/utilidades.js');

test('acotar deja el valor dentro del rango y respeta el NaN', () => {
  assert.equal(acotar(5, 0, 10), 5);
  assert.equal(acotar(-3, 0, 10), 0);
  assert.equal(acotar(30, 0, 10), 10);
  assert.equal(acotar(0.5, 0, 1), 0.5);
  assert.ok(Number.isNaN(acotar(NaN, 0, 10)));
});

test('acotar da lo mismo que Math.max(lo, Math.min(hi, x)) mientras lo <= hi', () => {
  for (const x of [-100, -1, 0, 0.3, 1, 7, 127, 1e9]) {
    for (const [lo, hi] of [[0, 1], [1, 127], [-9, 9], [0.25, 0.75]]) {
      assert.equal(acotar(x, lo, hi), Math.max(lo, Math.min(hi, x)));
    }
  }
});

test('aBytes acepta ArrayBuffer y vistas, y rechaza lo demás con un error claro', () => {
  const u8 = new Uint8Array([1, 2, 3]);
  assert.equal(aBytes(u8), u8);
  assert.deepEqual(Array.from(aBytes(u8.buffer)), [1, 2, 3]);
  assert.deepEqual(Array.from(aBytes(new DataView(u8.buffer, 1, 2))), [2, 3]);
  for (const malo of [null, undefined, 'x', 7, {}, [1, 2]]) assert.throws(() => aBytes(malo), /ArrayBuffer o un Uint8Array/);
});

test('el canal de la batería es el 10 de General MIDI, contado desde 0', () => {
  assert.equal(CANAL_BATERIA, 9);
});
