'use strict';

// Movimientos, lunas, estaciones y ángulos: contra las fechas de JPL Horizons (datos/estatico/referencia-sucesos.json) y en los bordes.

const test = require('node:test');
const assert = require('node:assert/strict');
const { E, cerca } = require('./ayudas.js');
const SUCESOS = require('../../datos/estatico/referencia-sucesos.json');
// De Júpiter a Neptuno: van tan despacio que el salto entre tablas se nota en su velocidad.
const LENTOS = E.CUERPOS.slice(5);

test('movimientos: cada cambio de sentido de Horizons sale «estacionario», y a los dos lados el sentido es el bueno', () => {
  assert.ok(SUCESOS.cambios_de_sentido.length > 100);
  for (const c of SUCESOS.cambios_de_sentido) {
    const donde = `${c.planeta} en jd ${c.jd}`;
    const [antes, despues] = c.pasa_a === 'retrogrado' ? ['directo', 'retrogrado'] : ['retrogrado', 'directo'];
    assert.equal(E.movimientos(c.jd)[c.planeta].estado, 'estacionario', donde);
    assert.equal(E.movimientos(c.jd - 3)[c.planeta].estado, antes, donde);
    assert.equal(E.movimientos(c.jd + 3)[c.planeta].estado, despues, donde);
  }
});

test('movimientos: el salto entre las tablas del JPL (1800 y 2050) no parece un retroceso', () => {
  for (const frontera of [2451545 - 36525 * 2, 2451545 + 36525 * 0.5]) {
    let anterior = E.movimientos(frontera - 31 / 24);
    for (let h = -30; h <= 30; h++) {
      const m = E.movimientos(frontera + h / 24);
      for (const p of LENTOS) cerca(m[p].velocidad, anterior[p].velocidad, 0.05, `${p} a ${h} h de la frontera`);
      anterior = m;
      assert.equal(m.sol.estado, 'directo');
      assert.equal(m.luna.estado, 'directo');
    }
  }
});

test('lunasCercanas: las de Horizons, dentro del margen que se declara', () => {
  for (const l of SUCESOS.lunas) {
    for (const [desde, lado] of [[l.jd + 1, 'anterior'], [l.jd - 1, 'siguiente']]) {
      const luna = E.lunasCercanas(desde)[l.id][lado];
      cerca(luna.jd, l.jd, luna.margen_horas / 24, `luna ${l.id} ${lado}`);
    }
  }
});

test('lunasCercanas: la anterior no es posterior, la siguiente no es anterior, y fuera del rango es null', () => {
  for (let jd = 2451545; jd < 2451605; jd += 0.37) {
    for (const luna of Object.values(E.lunasCercanas(jd))) {
      assert.ok(luna.anterior.jd <= jd + 1e-6 && jd <= luna.siguiente.jd + 1e-6);
      cerca(luna.siguiente.jd - luna.anterior.jd, 29.53, 0.35, 'mes lunar');
    }
  }
  assert.ok(Object.values(E.lunasCercanas(E.JD_MINIMO)).every((l) => l.anterior === null && l.siguiente));
  assert.ok(Object.values(E.lunasCercanas(E.JD_MAXIMO)).every((l) => l.siguiente === null && l.anterior));
});

test('estacionesDelAnio: las de Horizons, dentro del margen que se declara', () => {
  for (const s of SUCESOS.estaciones) {
    const { anio } = E.fechaDeDiaJuliano(s.jd, 'gregoriano');
    const estacion = E.estacionesDelAnio(anio, 'gregoriano').find((e) => e.id === s.id);
    cerca(estacion.jd, s.jd, estacion.margen_horas / 24, `${s.id} de ${anio}`);
  }
});

test('estacionesDelAnio: cuatro al año en el gregoriano; en el juliano, a veces tres o cinco, sin perder ni repetir ninguna', () => {
  let anterior = null;
  for (let anio = -3000; anio <= 3000; anio += 1) {
    const estaciones = E.estacionesDelAnio(anio, 'juliano');
    assert.ok(estaciones.length >= 3 && estaciones.length <= 5, String(anio));
    for (const e of estaciones) {
      if (anterior) cerca(e.jd - anterior, 91.3, 4, `${e.id} de ${anio}`);
      anterior = e.jd;
    }
    if (anio % 50 === 0) assert.equal(E.estacionesDelAnio(anio, 'gregoriano').length, 4, String(anio));
  }
});

test('angulosEntreAstros: mide por el camino corto y solo da las parejas dentro de la tolerancia', () => {
  const lejos = { sol: 359, luna: 2, mercurio: 25, venus: 40, marte: 142, jupiter: 157, saturno: 179.5, urano: 195, neptuno: 220 };
  const angulos = E.angulosEntreAstros(lejos, 3);
  assert.deepEqual(angulos[0], { astros: ['sol', 'luna'], angulo: 'conjuncion', separacion: 3, diferencia: 3 });
  assert.ok(angulos.some((a) => a.astros.join() === 'sol,saturno' && a.angulo === 'oposicion' && a.diferencia === 0.5));
  assert.ok(!E.angulosEntreAstros(lejos, 2.9).some((a) => a.astros.join() === 'sol,luna'));
});

test('lo que no vale lanza', () => {
  const lon = E.longitudes(2451545);
  assert.throws(() => E.movimientos(NaN), TypeError);
  assert.throws(() => E.lunasCercanas(0), RangeError);
  assert.throws(() => E.estacionesDelAnio(3001, 'gregoriano'), RangeError);
  assert.throws(() => E.estacionesDelAnio(2024, 'gregoriano', 15), RangeError);
  assert.throws(() => E.angulosEntreAstros(lon, 15), RangeError);
  assert.throws(() => E.angulosEntreAstros({ sol: 1 }), TypeError);
});
