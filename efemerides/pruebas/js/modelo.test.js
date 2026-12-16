'use strict';

// El modelo (datos/estatico/modelo.json) está completo y es coherente.

const test = require('node:test');
const assert = require('node:assert/strict');
const { MODELO, cerca } = require('./ayudas.js');

test('el modelo está completo: 8 cuerpos con 6 elementos y su velocidad en cada tabla, 4 gigantes con b, c, s y f, 32 términos lunares', () => {
  const cuerpos = ['mercurio', 'venus', 'tierra_luna', 'marte', 'jupiter', 'saturno', 'urano', 'neptuno'];
  for (const tabla of [MODELO.tabla1.elementos, MODELO.tabla2.elementos]) {
    assert.deepEqual(Object.keys(tabla), cuerpos);
    for (const c of cuerpos) {
      assert.deepEqual(Object.keys(tabla[c]), MODELO.orden_elementos);
      for (const k of MODELO.orden_elementos) {
        assert.equal(tabla[c][k].length, 2);
        assert.ok(tabla[c][k].every(Number.isFinite));
      }
    }
  }
  assert.deepEqual(Object.keys(MODELO.tabla2.terminos_m), ['jupiter', 'saturno', 'urano', 'neptuno']);
  assert.equal(MODELO.terminos_lunares.length, 32);
  assert.equal(MODELO.signos.length, 12);
  assert.equal(MODELO.fases.length, 8);
  assert.equal(MODELO.cuerpos.length, 9);
  // Los semiejes son los de los planetas (en ua): una columna cambiada de sitio se vería aquí.
  const semieje = Object.fromEntries(cuerpos.map((c) => [c, MODELO.tabla1.elementos[c].a[0]]));
  assert.ok(semieje.mercurio < semieje.venus && semieje.venus < semieje.tierra_luna && semieje.tierra_luna < semieje.marte);
  assert.ok(semieje.marte < semieje.jupiter && semieje.jupiter < semieje.saturno && semieje.saturno < semieje.urano && semieje.urano < semieje.neptuno);
  // La tercera ley de Kepler con la velocidad media: L̇ (°/siglo) · a^1,5 es casi constante (360° · 100 / 365,25 d ≈ 98,6 por año).
  for (const c of cuerpos) {
    const revolucionesPorSiglo = MODELO.tabla1.elementos[c].L[1] / 360;
    cerca(revolucionesPorSiglo * Math.pow(MODELO.tabla1.elementos[c].a[0], 1.5), 100, 0.5, c);
  }
});
