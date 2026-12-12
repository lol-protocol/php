'use strict';

// Hechos astronómicos conocidos: equinoccios y solsticios, fases, velocidades, elongaciones y retrogradación.

const test = require('node:test');
const assert = require('node:assert/strict');
const { E, diferencia, cerca } = require('./ayudas.js');

test('ΔT: la parábola de Morrison y Stephenson', () => {
  cerca(E.deltaT(E.diaJuliano(1820, 1, 1, 'gregoriano')), -20, 0.2);
  cerca(E.deltaT(E.diaJuliano(-500, 1, 1, 'juliano')), 17190, 700);
  assert.ok(E.deltaT(E.diaJuliano(-3000, 1, 1, 'juliano')) > E.deltaT(E.diaJuliano(-1000, 1, 1, 'juliano')));
});

test('el Sol: equinoccios y solsticios de 2000 (tiempos de las tablas del U. S. Naval Observatory)', () => {
  // 2000-03-20 07:35 UT: longitud 0°. 2000-06-21 01:48 UT: 90°. 2000-09-22 17:27 UT: 180°. 2000-12-21 13:37 UT: 270°.
  const casos = [[3, 20, 7 + 35 / 60, 0], [6, 21, 1 + 48 / 60, 90], [9, 22, 17 + 27 / 60, 180], [12, 21, 13 + 37 / 60, 270]];
  for (const [mes, dia, hora, lon] of casos) {
    const jd = E.diaJuliano(2000, mes, dia, 'gregoriano') + hora / 24;
    cerca(Math.abs(diferencia(E.longitudes(jd).sol, lon)), 0, 0.03, `${dia}/${mes}/2000`);
  }
});

test('la Luna: luna nueva y llena de enero de 2000, y el eclipse total de Sol de 1999-08-11', () => {
  const nueva = E.diaJuliano(2000, 1, 6, 'gregoriano') + (18 + 14 / 60) / 24;
  cerca(Math.abs(E.faseLunar(E.longitudes(nueva).sol, E.longitudes(nueva).luna).elongacion + 180) % 360 - 180, 0, 0.3, 'nueva');
  const llena = E.diaJuliano(2000, 1, 21, 'gregoriano') + (4 + 40 / 60) / 24;
  cerca(Math.abs(E.faseLunar(E.longitudes(llena).sol, E.longitudes(llena).luna).elongacion - 180), 0, 0.3, 'llena');
  const eclipse = E.diaJuliano(1999, 8, 11, 'gregoriano') + (11 + 3 / 60) / 24;
  const l = E.longitudes(eclipse);
  cerca(Math.abs(diferencia(l.luna, l.sol)), 0, 0.3, 'eclipse');
  assert.equal(E.signoDeLongitud(l.sol).signo, 'leo');
});

test('la Luna recorre entre 11 y 15,5° al día, y el Sol, cerca de 1°', () => {
  let jd = E.diaJuliano(2024, 1, 1, 'gregoriano');
  let previas = E.longitudes(jd);
  for (let i = 0; i < 400; i++) {
    jd += 1;
    const l = E.longitudes(jd);
    const luna = diferencia(l.luna, previas.luna);
    const sol = diferencia(l.sol, previas.sol);
    assert.ok(luna > 11 && luna < 15.6, `luna ${luna}`);
    assert.ok(sol > 0.9 && sol < 1.1, `sol ${sol}`);
    previas = l;
  }
});

test('Mercurio y Venus nunca se alejan del Sol más de 28° y 48°', () => {
  let jd = E.diaJuliano(2000, 1, 1, 'gregoriano');
  let maxMercurio = 0;
  let maxVenus = 0;
  for (let i = 0; i < 800; i++) {
    jd += 1;
    const l = E.longitudes(jd);
    maxMercurio = Math.max(maxMercurio, Math.abs(diferencia(l.mercurio, l.sol)));
    maxVenus = Math.max(maxVenus, Math.abs(diferencia(l.venus, l.sol)));
  }
  assert.ok(maxMercurio > 20 && maxMercurio < 28.5, `Mercurio ${maxMercurio}`);
  assert.ok(maxVenus > 40 && maxVenus < 48.5, `Venus ${maxVenus}`);
});

test('los planetas exteriores retroceden alguna vez (movimiento retrógrado)', () => {
  for (const c of ['marte', 'jupiter', 'saturno', 'urano', 'neptuno']) {
    let jd = E.diaJuliano(2020, 1, 1, 'gregoriano');
    let previa = E.longitudes(jd)[c];
    let retrogrado = false;
    for (let i = 0; i < 800 && !retrogrado; i++) {
      jd += 1;
      const lon = E.longitudes(jd)[c];
      if (diferencia(lon, previa) < 0) retrogrado = true;
      previa = lon;
    }
    assert.ok(retrogrado, c);
  }
});

test('las longitudes siempre están en [0, 360) y no son NaN, en todo el rango', () => {
  for (let anio = -3000; anio <= 3000; anio += 13) {
    const l = E.longitudes(E.diaJuliano(anio, 6, 15, anio < 1582 ? 'juliano' : 'gregoriano'));
    for (const c of E.CUERPOS) assert.ok(l[c] >= 0 && l[c] < 360, `${c} ${anio}: ${l[c]}`);
  }
});
