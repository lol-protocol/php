'use strict';

// Estructura del catálogo datos/estatico/astros.json: cuántos hay, sus categorías, padres, campos y rotación.

const test = require('node:test');
const assert = require('node:assert/strict');
const { DATOS, ASTROS, HEX, TIPOS_TEXTURA } = require('./ayudas-datos.js');

test('hay 12 planetas (con 4 enanos), 21 lunas y 19 soles, con id único', () => {
  const ids = ASTROS.map(a => a.id);
  assert.equal(new Set(ids).size, ids.length, 'ids repetidos');
  const cuenta = c => ASTROS.filter(a => a.categoria === c).length;
  assert.equal(cuenta('planeta'), 12);
  assert.equal(cuenta('luna'), 21);
  assert.equal(cuenta('sol'), 19);
});

test('cada categoría del catálogo existe en categorias', () => {
  for (const a of ASTROS) {
    assert.ok(DATOS.categorias[a.categoria], `categoría desconocida en ${a.id}`);
  }
});

test('cada luna apunta a un cuerpo padre que existe', () => {
  const ids = new Set(ASTROS.map(a => a.id));
  for (const a of ASTROS.filter(x => x.categoria === 'luna')) {
    assert.ok(ids.has(a.padre), `${a.id} tiene padre ${a.padre}, que no existe`);
  }
});

test('planetas y lunas traen radio, masa y periodos; los soles, radio y masa solares', () => {
  for (const a of ASTROS.filter(x => x.categoria !== 'sol')) {
    assert.ok(a.radio_km > 0, `${a.id}: radio`);
    assert.ok(a.masa_kg > 0, `${a.id}: masa`);
    assert.notEqual(a.periodo_rotacion_h, 0, `${a.id}: rotación`);
  }
  for (const a of ASTROS.filter(x => x.categoria === 'sol')) {
    assert.ok(a.radio_solar > 0 && a.masa_solar > 0, `${a.id}: radio o masa solar`);
    assert.ok(a.temperatura_superficial_k > 1000, `${a.id}: temperatura`);
  }
});

test('los planetas traen inclinación del eje (null si no se conoce); las lunas y soles no', () => {
  const desconocida = ['eris', 'makemake'];
  for (const a of ASTROS.filter(x => x.categoria === 'planeta')) {
    if (desconocida.includes(a.id)) {
      assert.equal(a.inclinacion_eje_grados, null, `${a.id}: su inclinación no se conoce`);
      continue;
    }
    assert.equal(typeof a.inclinacion_eje_grados, 'number', `${a.id}: inclinación`);
    assert.ok(a.inclinacion_eje_grados >= 0 && a.inclinacion_eje_grados <= 180, `${a.id}: inclinación fuera de 0..180`);
  }
  for (const a of ASTROS.filter(x => x.categoria !== 'planeta')) {
    assert.equal(a.inclinacion_eje_grados, undefined, `${a.id} no debería tener inclinación`);
  }
});

test('rotación retrógrada solo en Venus, Urano, Plutón, Tritón y Caronte', () => {
  const retro = ASTROS.filter(a => a.periodo_rotacion_h < 0).map(a => a.id).sort();
  assert.deepEqual(retro, ['caronte', 'pluton', 'triton', 'urano', 'venus']);
});

test('las lunas giran sincronizadas: su rotación coincide con su periodo orbital', () => {
  // Todas las lunas del catálogo están en rotación sincrónica; si un dato no cuadra, se copió mal.
  for (const a of ASTROS.filter(x => x.categoria === 'luna')) {
    const orbitaH = a.periodo_orbital_dias * 24;
    const dif = Math.abs(Math.abs(a.periodo_rotacion_h) - orbitaH) / orbitaH;
    assert.ok(dif < 0.02, `${a.id}: rotación ${a.periodo_rotacion_h} h frente a órbita ${orbitaH.toFixed(1)} h`);
  }
});
