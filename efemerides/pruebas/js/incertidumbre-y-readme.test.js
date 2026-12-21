'use strict';

// La incertidumbre declarada por tramo y las tablas de exactitud del README, que tienen que ser las que mide el código.

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { E, MODELO, REFERENCIA, RAIZ, diferencia } = require('./ayudas.js');

test('la incertidumbre declarada cambia en los años -1000, 1800 y 2050 y existe para todos los cuerpos', () => {
  const T = MODELO.incertidumbre_grados;
  assert.deepEqual(T.tramos_hasta_anio, [-1000, 1800, 2050]);
  assert.deepEqual(Object.keys(T.por_cuerpo).sort(), [...E.CUERPOS].sort());
  const jd = (anio) => E.diaJuliano(anio, 6, 1, 'gregoriano');
  for (const c of E.CUERPOS) {
    assert.equal(T.por_cuerpo[c].length, 4);
    assert.equal(E.incertidumbre(c, jd(-3000)), T.por_cuerpo[c][0]);
    assert.equal(E.incertidumbre(c, jd(-1001)), T.por_cuerpo[c][0]);
    assert.equal(E.incertidumbre(c, jd(-999)), T.por_cuerpo[c][1]);
    assert.equal(E.incertidumbre(c, jd(1799)), T.por_cuerpo[c][1]);
    assert.equal(E.incertidumbre(c, jd(1801)), T.por_cuerpo[c][2]);
    assert.equal(E.incertidumbre(c, jd(2049)), T.por_cuerpo[c][2]);
    assert.equal(E.incertidumbre(c, jd(2051)), T.por_cuerpo[c][3]);
  }
  assert.throws(() => E.incertidumbre('pluton', jd(2000)), RangeError);
});

function filasDeTabla(texto, inicio) {
  // Las filas de la tabla que sigue a la línea `inicio` (que empieza con «| »): celdas sin los negritas ni la coma decimal.
  const lineas = texto.split('\n');
  const i = lineas.findIndex((l) => l.startsWith(inicio));
  assert.ok(i >= 0, `no encuentro «${inicio}» en el README`);
  const filas = [];
  for (let k = i + 2; k < lineas.length && lineas[k].startsWith('|'); k++) {
    filas.push(lineas[k].split('|').slice(1, -1).map((c) => c.trim().replace(/\*\*/g, '')));
  }
  return filas;
}

test('las dos tablas de exactitud del README son las que mide el código (el máximo medido, redondeado a 0,01°)', () => {
  const readme = fs.readFileSync(path.join(RAIZ, 'README.md'), 'utf8');
  const redondeado = (x) => x.toFixed(2).replace('.', ',');
  const tramo = (anio) => (anio < -1000 ? 0 : anio < 1000 ? 1 : anio < 1800 ? 2 : anio < 2050 ? 3 : 4);
  const maximos = Array.from({ length: 5 }, () => ({}));
  const cuantas = [0, 0, 0, 0, 0];
  for (const jd of REFERENCIA.jds) {
    const t = tramo(2000 + (jd - 2451545) / 365.25);
    cuantas[t]++;
    const l = E.longitudes(jd - E.deltaT(jd) / 86400);
    for (const c of E.CUERPOS) maximos[t][c] = Math.max(maximos[t][c] || 0, Math.abs(diferencia(l[c], REFERENCIA.longitudes[c][String(jd)])));
  }
  const filas = filasDeTabla(readme, '| Tramo |');
  assert.equal(filas.length, 5);
  filas.forEach((fila, t) => {
    assert.equal(fila[0].match(/\((\d+)/)[1], String(cuantas[t]), `fechas de la fila ${t}`);
    E.CUERPOS.forEach((c, i) => assert.equal(fila[i + 1], redondeado(maximos[t][c]), `fila ${t}, ${c}`));
  });
  // La incertidumbre declarada: la segunda tabla es la de datos/estatico/modelo.json, celda por celda.
  const declarada = filasDeTabla(readme, '| Hasta el año |');
  assert.equal(declarada.length, 4);
  declarada.forEach((fila, t) => E.CUERPOS.forEach((c, i) => {
    assert.equal(fila[i + 1], MODELO.incertidumbre_grados.por_cuerpo[c][t].toFixed(2).replace('.', ','), `incertidumbre ${t}, ${c}`);
  }));
});

test('incertidumbre rechaza los nombres heredados de Object (constructor, toString…) como cuerpos desconocidos', () => {
  for (const nombre of ['constructor', 'toString', 'valueOf', 'hasOwnProperty', '__proto__']) {
    assert.throws(() => E.incertidumbre(nombre, 2451545), RangeError, nombre);
  }
});
