'use strict';

// El día juliano: ejemplos de Meeus, la reforma de 1582, la vuelta a la fecha y fórmulas independientes.

const test = require('node:test');
const assert = require('node:assert/strict');
const { E, diferencia } = require('./ayudas.js');

test('día juliano: ejemplos de Meeus («Astronomical Algorithms», cap. 7)', () => {
  assert.equal(E.diaJuliano(2000, 1, 1.5, 'gregoriano'), 2451545.0);
  assert.equal(E.diaJuliano(1987, 1, 27, 'gregoriano'), 2446822.5);
  assert.equal(E.diaJuliano(1987, 6, 19.5, 'gregoriano'), 2446966.0);
  assert.equal(E.diaJuliano(1988, 1, 27, 'gregoriano'), 2447187.5);
  assert.equal(E.diaJuliano(1900, 1, 1, 'gregoriano'), 2415020.5);
  assert.equal(E.diaJuliano(1600, 12, 31, 'gregoriano'), 2305812.5);
  assert.equal(E.diaJuliano(837, 4, 10.3, 'juliano'), 2026871.8);
  assert.equal(E.diaJuliano(-1000, 2, 29, 'juliano'), 1355866.5);
  assert.equal(E.diaJuliano(-4712, 1, 1.5, 'juliano'), 0.0);
  assert.equal(E.diaJuliano(333, 1, 27.5, 'juliano'), 1842713.0);
});

test('la reforma de 1582: el 4 de octubre juliano es el día antes del 15 gregoriano', () => {
  assert.equal(E.diaJuliano(1582, 10, 4, 'juliano') + 1, E.diaJuliano(1582, 10, 15, 'gregoriano'));
  assert.equal(E.JD_REFORMA, E.diaJuliano(1582, 10, 15, 'gregoriano'));
});

test('fecha → día juliano → fecha es la identidad en los dos calendarios y todo el rango', () => {
  let n = 0;
  for (const calendario of E.CALENDARIOS) {
    for (let anio = E.ANIO_MINIMO; anio <= E.ANIO_MAXIMO; anio += 7) {
      for (const [mes, dia] of [[1, 1], [2, 28], [3, 1], [7, 15], [12, 31]]) {
        const jd = E.validarFecha(anio, mes, dia, calendario);
        const f = E.fechaDeDiaJuliano(jd, calendario);
        assert.deepEqual([f.anio, f.mes, f.dia], [anio, mes, dia], `${calendario} ${anio}-${mes}-${dia}`);
        n++;
      }
    }
  }
  assert.ok(n > 4000);
});

test('los días son consecutivos: cada día juliano sigue al anterior, sin saltos ni repeticiones', () => {
  for (const calendario of E.CALENDARIOS) {
    let jd = E.diaJuliano(1580, 1, 1, calendario);
    let previa = E.fechaDeDiaJuliano(jd, calendario);
    for (let i = 0; i < 3000; i++) {
      jd += 1;
      const f = E.fechaDeDiaJuliano(jd, calendario);
      const delMismoMes = f.anio === previa.anio && f.mes === previa.mes && f.dia === previa.dia + 1;
      const mesNuevo = f.dia === 1 && (f.mes === previa.mes + 1 || (previa.mes === 12 && f.mes === 1 && f.anio === previa.anio + 1));
      assert.ok(delMismoMes || mesNuevo, `${calendario}: ${JSON.stringify(previa)} → ${JSON.stringify(f)}`);
      previa = f;
    }
  }
});

test('el día juliano coincide con fórmulas independientes (Fliegel y Van Flandern; la juliana de Wikipedia) en todos los días del rango', () => {
  const fl = Math.floor;
  const bisJ = (y) => ((y % 4) + 4) % 4 === 0;
  const bisG = (y) => (bisJ(y) && ((y % 100) + 100) % 100 !== 0) || ((y % 400) + 400) % 400 === 0;
  const dias = (y, m, bis) => [31, bis(y) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][m - 1];
  let n = 0;
  for (let y = -3000; y <= 3000; y++) {
    for (let m = 1; m <= 12; m++) {
      for (let d = 1; d <= dias(y, m, bisJ); d++) {
        const jdn = 367 * y - Math.trunc(7 * (y + 5001 + Math.trunc((m - 9) / 7)) / 4) + Math.trunc(275 * m / 9) + d + 1729777;
        if (E.diaJuliano(y, m, d, 'juliano') !== jdn - 0.5) assert.fail(`juliano ${y}-${m}-${d}`);
        n++;
      }
      for (let d = 1; d <= dias(y, m, bisG); d++) {
        const a = fl((14 - m) / 12), yy = y + 4800 - a, mm = m + 12 * a - 3;
        const jdn = d + fl((153 * mm + 2) / 5) + 365 * yy + fl(yy / 4) - fl(yy / 100) + fl(yy / 400) - 32045;
        if (E.diaJuliano(y, m, d, 'gregoriano') !== jdn - 0.5) assert.fail(`gregoriano ${y}-${m}-${d}`);
        n++;
      }
    }
  }
  assert.ok(n > 4.3e6, `solo ${n} días`);
});

test('el primer y el último día del rango se calculan en los dos calendarios, con cualquier hora y huso', () => {
  // El juliano y el gregoriano se llevan decenas de días en los extremos: una fecha que validarFecha acepta no puede fallar después.
  for (const calendario of E.CALENDARIOS) {
    for (const [anio, mes, dia] of [[E.ANIO_MINIMO, 1, 1], [E.ANIO_MAXIMO, 12, 31]]) {
      for (const opciones of [{}, { hora: 0, zona: 14 }, { hora: 0, zona: -14 }, { hora: 23.99, zona: 14 }, { hora: 23.99, zona: -14 }, { sistema: 'sideral' }]) {
        assert.doesNotThrow(() => E.posicionesDeUnaFecha(anio, mes, dia, calendario, opciones), `${calendario} ${anio}-${mes}-${dia} ${JSON.stringify(opciones)}`);
      }
    }
  }
  // Y justo fuera de esos extremos sí falla: el rango no se ensancha de más.
  assert.throws(() => E.longitudes(E.JD_MINIMO - 0.5), RangeError);
  assert.throws(() => E.longitudes(E.JD_MAXIMO + 0.5), RangeError);
  assert.ok(E.JD_MAXIMO - E.diaJuliano(3000, 12, 31, 'gregoriano') < 25, 'el margen sobre el último día gregoriano es la diferencia entre calendarios (21 días en el 3000) más 3');
});
