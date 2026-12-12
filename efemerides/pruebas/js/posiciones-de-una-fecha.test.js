'use strict';

// Posiciones de una fecha de calendario: con y sin hora, zona horaria, signos del día y entradas inválidas.

const test = require('node:test');
const assert = require('node:assert/strict');
const { E } = require('./ayudas.js');

test('con hora exacta hay un solo signo por cuerpo; sin hora, la Luna puede tener dos', () => {
  const exacta = E.posicionesDeUnaFecha(1987, 1, 27, 'gregoriano', { hora: 14.5, zona: -5 });
  assert.equal(exacta.preciso, true);
  for (const c of E.CUERPOS) assert.equal(exacta.signos[c].length, 1);
  assert.equal(exacta.cuerpos.sol.signo, 'acuario');
  const aproximada = E.posicionesDeUnaFecha(1987, 1, 27, 'gregoriano');
  assert.equal(aproximada.preciso, false);
  let con2 = 0;
  for (let d = 1; d <= 28; d++) {
    const p = E.posicionesDeUnaFecha(2024, 2, d, 'gregoriano');
    assert.ok(p.signos.luna.length <= 2);
    assert.ok(p.signos.sol.length >= 1);
    if (p.signos.luna.length === 2) con2++;
  }
  // La Luna cambia de signo cada 2,3 días: en 28 días lo hace unas 12 veces.
  assert.ok(con2 >= 10 && con2 <= 14, `con2=${con2}`);
});

test('la hora y la zona mueven el instante: las 0 h en UT+3 son las 21 h UT del día anterior', () => {
  const a = E.posicionesDeUnaFecha(2000, 1, 6, 'gregoriano', { hora: 0, zona: 3 });
  const b = E.posiciones(E.diaJuliano(2000, 1, 5, 'gregoriano') + 21 / 24);
  assert.equal(a.jd, b.jd);
  assert.equal(a.cuerpos.luna.longitud, b.cuerpos.luna.longitud);
});

test('sin hora, el signo que sale es el del mediodía y está entre los posibles', () => {
  for (const [y, m, d] of [[1987, 1, 27], [1066, 10, 14], [2000, 1, 21], [1918, 2, 14]]) {
    const p = E.posicionesDeUnaFecha(y, m, d, y < 1582 ? 'juliano' : 'gregoriano');
    for (const c of E.CUERPOS) assert.ok(p.signos[c].includes(p.cuerpos[c].signo), `${c} ${y}-${m}-${d}`);
  }
});

test('un planeta que cruza un límite y retrocede el mismo día pasa por los dos signos (Mercurio, 4 de enero de 1970)', () => {
  const p = E.posicionesDeUnaFecha(1970, 1, 4, 'gregoriano');
  assert.deepEqual(p.signos.mercurio, ['capricornio', 'acuario']);
  // Control negativo: mirar solo el principio y el final del día, como se hacía, se pierde un signo o los deja iguales.
  const jd0 = E.validarFecha(1970, 1, 4, 'gregoriano');
  const inicio = E.posiciones(jd0).cuerpos.mercurio.signo;
  const fin = E.posiciones(jd0 + 1 - 1e-9).cuerpos.mercurio.signo;
  assert.ok(new Set([inicio, fin]).size < p.signos.mercurio.length, `${inicio} → ${fin}`);
});

test('los signos posibles incluyen siempre el del principio, el del mediodía y el del final del día, y no se repiten', () => {
  for (let d = 1; d <= 31; d++) {
    const p = E.posicionesDeUnaFecha(2024, 1, d, 'gregoriano', { sistema: d % 2 ? 'tropical' : 'sideral' });
    const jd0 = E.validarFecha(2024, 1, d, 'gregoriano');
    for (const c of E.CUERPOS) {
      assert.equal(new Set(p.signos[c]).size, p.signos[c].length);
      for (const jd of [jd0, jd0 + 0.5, jd0 + 1 - 1e-9]) {
        assert.ok(p.signos[c].includes(E.posiciones(jd, p.sistema).cuerpos[c].signo), `${c} ${d}`);
      }
    }
  }
});

test('las entradas inválidas lanzan en posicionesDeUnaFecha y en longitudes', () => {
  assert.throws(() => E.posicionesDeUnaFecha(2024, 2, 30, 'gregoriano'), RangeError);
  assert.throws(() => E.posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', { hora: 24 }), RangeError);
  assert.throws(() => E.posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', { hora: -1 }), RangeError);
  assert.throws(() => E.posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', { zona: 15 }), RangeError);
  assert.throws(() => E.posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', { sistema: 'x' }), RangeError);
  assert.throws(() => E.posicionesDeUnaFecha(2024, 2, 1, 'maya'), RangeError);
  assert.throws(() => E.longitudes(NaN), TypeError);
  assert.throws(() => E.longitudes('2451545'), TypeError);
  assert.throws(() => E.longitudes(E.diaJuliano(-3001, 1, 1, 'juliano')), RangeError);
  assert.throws(() => E.longitudes(E.diaJuliano(3002, 1, 1, 'juliano')), RangeError);
  assert.doesNotThrow(() => E.longitudes(E.diaJuliano(-3000, 1, 2, 'juliano')));
  assert.doesNotThrow(() => E.longitudes(E.diaJuliano(3000, 12, 31, 'gregoriano')));
});
