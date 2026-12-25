'use strict';

// La tabla de la adopción del gregoriano: que cada salto de fechas cuadre y que se ordene y se redacte bien.

const test = require('node:test');
const assert = require('node:assert/strict');

const E = require('../../js/efemerides.js');
const { filasDeAdopcion } = require('../../js/pagina/adopcion.js');
const datos = require('../../datos/estatico/adopcion-gregoriano.json');

const jd = (f, calendario) => E.diaJuliano(f.anio, f.mes, f.dia, calendario);
const existe = (f, calendario) => E.fechaDeDiaJuliano(jd(f, calendario), calendario).dia === f.dia;

test('el primer día gregoriano es el siguiente al último juliano (salvo donde cambió la línea de fecha)', () => {
  for (const l of datos.lugares.filter(x => x.ultimo)) {
    assert.ok(existe(l.ultimo, 'juliano') && existe(l.primero, 'gregoriano'), l.id);
    // Alaska cambió a la vez la línea de fecha: el primer día gregoriano es el mismo instante que el último juliano.
    assert.equal(jd(l.primero, 'gregoriano') - jd(l.ultimo, 'juliano'), l.linea_de_fecha ? 0 : 1, l.id);
  }
});

test('quien no venía del juliano dice de qué calendario venía; los ids no se repiten', () => {
  for (const l of datos.lugares) assert.equal(!l.ultimo, !!l.antes, l.id);
  assert.equal(new Set(datos.lugares.map(l => l.id)).size, datos.lugares.length);
  // Las de Wikipedia, fijadas en una revisión.
  assert.ok(datos.fuentes.every(u => u.startsWith('https://')));
  assert.ok(datos.fuentes.filter(u => u.includes('wikipedia.org')).every(u => /oldid=\d+$/.test(u)));
});

test('las filas van del cambio más antiguo al más reciente, con las fechas escritas', () => {
  const filas = filasDeAdopcion(datos);
  assert.equal(filas.length, datos.lugares.length);
  assert.equal(filas[0].primero, '15 de octubre de 1582 d. C.');
  assert.equal(filas[0].antes, '4 de octubre de 1582 d. C. (juliano)');
  assert.equal(filas[filas.length - 1].lugar, 'Arabia Saudí');
  assert.equal(filas[filas.length - 1].antes, 'Calendario islámico');
});
