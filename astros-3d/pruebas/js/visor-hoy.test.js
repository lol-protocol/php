'use strict';

// La línea «Ahora, visto desde la Tierra» de la ficha (js/visor/hoy.js), con el cálculo de efemerides/.

const test = require('node:test');
const assert = require('node:assert/strict');

const H = require('../../js/visor/hoy.js');
const E = require('../../../efemerides/js/efemerides.js');
const textos = require('../../../efemerides/js/pagina/textos.js');
const { ASTROS } = require('./ayudas-datos.js');

const real = { posiciones: E.posiciones, movimientos: E.movimientos, textos: textos };

test('el día juliano del reloj: el 1 de enero de 2000 a mediodía UT es J2000', () => {
  assert.equal(H.diaJulianoDe(new Date(Date.UTC(2000, 0, 1, 12))), 2451545);
});

test('hay línea justo para los astros que efemerides/ calcula', () => {
  const con = ASTROS.filter(a => H.lineaDeHoy(a.id, 2451545, real)).map(a => a.id);
  assert.deepEqual(con.sort(), [...E.CUERPOS].sort());
  assert.equal(H.lineaDeHoy('constructor', 2451545, real), null);
});

test('dice el grado y el signo; de la Luna, la fase', () => {
  // En J2000 el Sol estaba a unos 10° de Capricornio.
  assert.match(H.lineaDeHoy('sol', 2451545, real), /^Ahora, visto desde la Tierra: 10(,\d)?° de Capricornio\. Zodiaco tropical\.$/);
  assert.match(H.lineaDeHoy('luna', 2451545, real), / de Escorpio \([a-zá-ú ]+\)\. Zodiaco tropical\.$/);
});

test('avisa del retroceso y del límite de signo, sin redondear a 30°', () => {
  const falso = {
    textos: textos,
    posiciones: () => ({ cuerpos: { marte: { grado: 29.97, signo: 'aries', dudoso: true, signo_vecino: 'tauro' } } }),
    movimientos: () => ({ marte: { estado: 'retrogrado' } })
  };
  assert.equal(H.lineaDeHoy('marte', 0, falso), 'Ahora, visto desde la Tierra: 29,9° de Aries, retrógrado. Zodiaco tropical; muy cerca del límite con Tauro.');
});

test('sin el núcleo de efemerides/ no hay línea', () => {
  assert.equal(H.lineaDeAhora('marte'), null);
});
