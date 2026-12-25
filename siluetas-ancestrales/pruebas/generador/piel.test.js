// El sorteo de la piel: siempre un tono de la lista del pueblo o del traje, y todos con la misma frecuencia.
import test from 'node:test';
import assert from 'node:assert/strict';
import { ATUENDOS, ETNIAS, PIELES } from '../../src/index.js';
import { elegirPiel } from '../../src/generador/rasgos-persona.js';
import { crearAzar } from '../../src/nucleo/azar.js';
import { variar } from '../../src/nucleo/color.js';

/** Sortea con la semilla, pero sin la variación individual: así la piel que sale es la del catálogo. */
const sinVariacion = (semilla) => ({ elegir: crearAzar(semilla).elegir, entre: (a, b) => (a + b) / 2, n: () => 0.5 });
/** Los tonos de una lista de ids, tal como salen sin variación. */
const tonosDe = (ids) => ids.map((id) => variar(PIELES.find((p) => p.id === id).hex, sinVariacion(1), { tono: 3, sat: 0.03, luz: 0.025 }));

test('la piel de un pueblo sale siempre de su lista', () => {
  for (const e of ETNIAS) {
    const tonos = tonosDe(e.pieles);
    for (let s = 0; s < 40; s++) {
      const piel = elegirPiel(sinVariacion(`${e.id}:${s}`), { pieles: null }, {}, [{ e, peso: 1 }]);
      assert.ok(tonos.includes(piel), `${e.id}/${s}: ${piel} no está en ${e.pieles.join(', ')}`);
    }
  }
});

test('la piel de un traje con lista propia sale siempre de ella', () => {
  for (const a of ATUENDOS.filter((x) => x.pieles)) {
    const tonos = tonosDe(a.pieles);
    for (let s = 0; s < 20; s++) assert.ok(tonos.includes(elegirPiel(sinVariacion(`${a.id}:${s}`), a, {}, null)), a.id);
  }
});

test('sin lista, los tonos salen con frecuencias parejas', () => {
  const N = 6000, cuenta = {};
  for (let s = 0; s < N; s++) { const h = elegirPiel(sinVariacion(`t${s}`), { pieles: null }, {}, null); cuenta[h] = (cuenta[h] ?? 0) + 1; }
  assert.equal(Object.keys(cuenta).length, PIELES.length);
  for (const [hex, n] of Object.entries(cuenta)) assert.ok(Math.abs(n / N - 1 / PIELES.length) < 0.025, `${hex}: ${n} de ${N}`);
});
