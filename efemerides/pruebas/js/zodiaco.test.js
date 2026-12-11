'use strict';

// El zodiaco: signo de una longitud (tropical y sideral), fases de la Luna y margen al límite del signo.

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { E, RAIZ, cerca } = require('./ayudas.js');

test('el signo de una longitud: los límites caen donde tienen que caer', () => {
  const s = (l) => E.signoDeLongitud(l);
  assert.deepEqual([s(0).signo, s(0).grado], ['aries', 0]);
  assert.equal(s(29.999).signo, 'aries');
  assert.equal(s(30).signo, 'tauro');
  assert.equal(s(359.999).signo, 'piscis');
  assert.equal(s(360).signo, 'aries');
  assert.equal(s(-0.5).signo, 'piscis');
  assert.equal(s(725).signo, 'aries');
  E.SIGNOS.forEach((id, i) => assert.equal(s(i * 30 + 15).signo, id));
  cerca(s(100).grado, 10, 1e-12);
  assert.equal(s(100).indice, 3);
});

test('el orden de los signos coincide con el de signos-zodiacales/ (si está al lado)', (t) => {
  const ruta = path.join(RAIZ, '..', 'signos-zodiacales', 'datos', 'signos.json');
  if (!fs.existsSync(ruta)) return t.skip('no está signos-zodiacales/');
  const ids = JSON.parse(fs.readFileSync(ruta, 'utf8')).signos.filter((x) => x.tipo === 'occidental').map((x) => x.id);
  assert.deepEqual(E.SIGNOS, ids);
});

test('sideral: la ayanamsa de Lahiri resta ~24° (en 2000: 23,85°)', () => {
  cerca(E.ayanamsa(2451545.0), 23.85306, 1e-9);
  const r = E.signoDeLongitud(24, 'sideral', 2451545.0);
  assert.equal(r.signo, 'aries');
  cerca(r.grado, 0.14694, 1e-4);
  assert.equal(E.signoDeLongitud(10, 'sideral', 2451545.0).signo, 'piscis');
  assert.throws(() => E.signoDeLongitud(10, 'ptolemaico', 2451545.0), RangeError);
  // Sin el día juliano la ayanamsa sería la de ninguna fecha: se rechaza en vez de dar un signo equivocado en silencio.
  assert.throws(() => E.signoDeLongitud(10, 'sideral'), /hace falta jdUT/);
  assert.throws(() => E.signoDeLongitud(10, 'sideral', NaN), TypeError);
  assert.throws(() => E.signoDeLongitud(10, 'sideral', '2451545'), TypeError);
  assert.throws(() => E.signoDeLongitud(NaN), TypeError);
  assert.equal(E.signoDeLongitud(10).signo, 'aries'); // en tropical no hace falta
  // La ayanamsa crece con los años: 50,29″ al año.
  cerca(E.ayanamsa(2451545.0 + 365.25 * 100) - E.ayanamsa(2451545.0), 50.29 * 100 / 3600, 1e-9);
});

test('fases de la Luna: ocho, cada una en su tramo de 45°', () => {
  const casos = [[0, 'nueva'], [22.4, 'nueva'], [22.6, 'creciente'], [45, 'creciente'], [90, 'cuarto_creciente'], [135, 'gibosa_creciente'],
    [180, 'llena'], [225, 'gibosa_menguante'], [270, 'cuarto_menguante'], [315, 'menguante'], [337.4, 'menguante'], [337.6, 'nueva'], [359.9, 'nueva']];
  for (const [elong, fase] of casos) {
    assert.equal(E.faseLunar(100, 100 + elong).fase, fase, `elongación ${elong}`);
  }
  assert.equal(E.faseLunar(350, 10).elongacion, 20);
  cerca(E.faseLunar(0, 0).iluminacion, 0, 1e-12);
  cerca(E.faseLunar(0, 90).iluminacion, 0.5, 1e-12);
  cerca(E.faseLunar(0, 180).iluminacion, 1, 1e-12);
  assert.deepEqual(new Set(casos.map((c) => c[1])), new Set(E.FASES));
});

test('margen al límite del signo: cuánto falta, qué signo hay al otro lado y si el resultado es dudoso', () => {
  const m = (l) => E.margenDeSigno(l);
  cerca(m(10).margen, 10, 1e-12);
  assert.equal(m(10).vecino, 'piscis');
  cerca(m(29).margen, 1, 1e-12);
  assert.equal(m(29).vecino, 'tauro');
  cerca(m(359).margen, 1, 1e-12);
  assert.equal(m(359).vecino, 'aries'); // piscis → aries da la vuelta
  assert.equal(m(0).vecino, 'piscis');
  assert.equal(m(0).margen, 0);
  assert.equal(m(15).vecino, 'tauro');
  cerca(m(15).margen, 15, 1e-12);
  // Con una longitud en la cúspide el Sol sale «dudoso» (su incertidumbre en 2000 es 0,03°) y a 1° no.
  const jd = E.diaJuliano(2000, 3, 20, 'gregoriano') + 0.3; // equinoccio: el Sol está a pocos minutos de 0°
  const p = E.posiciones(jd);
  assert.ok(p.cuerpos.sol.margen_grados < 0.1);
  assert.equal(p.cuerpos.sol.incertidumbre_grados, E.incertidumbre('sol', jd));
  assert.equal(p.cuerpos.sol.dudoso, p.cuerpos.sol.margen_grados < p.cuerpos.sol.incertidumbre_grados);
  for (const c of E.CUERPOS) {
    const q = p.cuerpos[c];
    assert.equal(q.dudoso, q.margen_grados < q.incertidumbre_grados);
    assert.ok(q.margen_grados >= 0 && q.margen_grados <= 15);
    assert.notEqual(q.signo_vecino, q.signo);
  }
  const dudosos = E.posiciones(E.diaJuliano(2000, 3, 20, 'gregoriano') + 0.2);
  assert.equal(dudosos.cuerpos.sol.dudoso, dudosos.cuerpos.sol.margen_grados < 0.03);
});
