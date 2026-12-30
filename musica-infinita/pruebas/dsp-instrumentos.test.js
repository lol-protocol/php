'use strict';

// dsp-instrumentos.js calcula, nota por nota, el sonido de los instrumentos percutidos y de la batería.
// Aquí se calcula una selección fija (cada instrumento en cinco notas, la receta por omisión y todos
// los golpes de batería) y un hash resume las muestras, cuantizadas a 16 bits para que no dependan de
// diferencias de redondeo. Si se reordena el código y el hash no cambia, suena exactamente igual.
// Si cambias a propósito cómo suena un instrumento, el hash cambia: actualízalo.

const test = require('node:test');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const { renderizar, renderizarBateria } = require('../js/dsp-instrumentos.js');
const { PRERENDER } = require('../js/dsp-recetas.js');

const SR = 22050;
const NOTAS = [28, 45, 60, 76, 96];
const INSTRUMENTOS = Array.from(PRERENDER).concat(['desconocido']);
const GOLPES = [35, 36, 37, 38, 39, 40, 41, 42, 44, 45, 46, 47, 49, 50, 51, 52, 53, 54, 55, 56, 57, 59, 70, 81];

function resumir(h, nombre, x) {
  let max = 0;
  const q = new Int16Array(x.length);
  for (let i = 0; i < x.length; i++) {
    q[i] = Math.round(x[i] * 32767);
    max = Math.max(max, Math.abs(x[i]));
  }
  h.update(nombre + ':' + x.length + '\n');
  h.update(Buffer.from(q.buffer));
  return max;
}

test('el sonido de los instrumentos percutidos y de la batería no cambia (hash de referencia)', () => {
  const h = crypto.createHash('sha256');
  for (const tipo of INSTRUMENTOS) {
    for (const nota of NOTAS) {
      const max = resumir(h, tipo + nota, renderizar(tipo, nota, SR));
      assert.ok(max > 0.5 && max <= 0.9001, tipo + ' ' + nota + ': el pico debe quedar normalizado a 0.9 (' + max + ')');
    }
  }
  for (const nota of GOLPES) {
    const max = resumir(h, 'bateria' + nota, renderizarBateria(nota, SR));
    assert.ok(max > 0.5 && max <= 0.9001, 'batería ' + nota + ': el pico debe quedar normalizado a 0.9 (' + max + ')');
  }
  assert.equal(h.digest('hex').slice(0, 16), '192099fffd072d54');
});

test('hay una receta por cada instrumento percutido y las notas graves duran más', () => {
  assert.equal(PRERENDER.size, 10);
  assert.ok(renderizar('piano', 36, SR).length > renderizar('piano', 96, SR).length);
});

test('un nombre que no es una receta suena como el tono simple, aunque se llame como algo de Object', () => {
  const simple = renderizar('desconocido', 60, SR);
  for (const nombre of ['constructor', 'toString', '__proto__', 'hasOwnProperty']) {
    assert.deepEqual(renderizar(nombre, 60, SR), simple, nombre);
  }
});

// Una cuerda pulsada (Karplus-Strong) más aguda que la mitad de la tasa de muestreo no cabe en la línea de
// retardo: antes la fracción de muestra salía negativa, el pasa-todo de afinación pasaba de 1 y las muestras
// crecían hasta el infinito (y un solo infinito en un buffer contamina la reverberación y el compresor).
// La tasa la pone el dispositivo de salida: unos auriculares Bluetooth en una llamada dan 16 kHz.
test('las cuerdas pulsadas nunca desbordan, ni con notas más agudas que la mitad de la tasa de muestreo', () => {
  for (const sr of [8000, 16000, 22050, 44100]) {
    for (const tipo of ['clave', 'guitarra', 'arpa', 'pizzicato', 'bajo']) {
      for (let nota = 100; nota <= 127; nota++) {
        const x = renderizar(tipo, nota, sr);
        let pico = 0;
        for (let i = 0; i < x.length; i++) {
          assert.ok(Number.isFinite(x[i]), tipo + ' nota ' + nota + ' a ' + sr + ' Hz: la muestra ' + i + ' no es finita');
          pico = Math.max(pico, Math.abs(x[i]));
        }
        assert.ok(pico <= 0.9001, tipo + ' nota ' + nota + ' a ' + sr + ' Hz: pico ' + pico);
      }
    }
  }
});
