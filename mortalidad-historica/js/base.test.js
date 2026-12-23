'use strict';
/* Pruebas de los ayudantes de js/mortalidad/base.js, solos. Uso, desde la carpeta del proyecto: node --test 'js/*.test.js' */
const test = require('node:test');
const assert = require('node:assert/strict');
require('./mortalidad.js'); // carga los módulos en el registro
const base = require('./mortalidad/registro.js').base;

test('porOmision devuelve el valor salvo que falte (undefined)', () => {
  assert.equal(base.porOmision(undefined, 5), 5);
  assert.equal(base.porOmision(0, 5), 0);
  assert.equal(base.porOmision(null, 5), null);
  assert.equal(base.porOmision('', 'T'), '');
});

test('excesoSobreVecinos: la mediana de los vecinos, con un número par o impar de ellos', () => {
  assert.equal(base.excesoSobreVecinos(300, [100, 100, 100, 100]), 3);
  assert.equal(base.excesoSobreVecinos(30, [10, 50, 10, 20, 10]), 3);   // mediana 10 (cinco vecinos)
  assert.equal(base.excesoSobreVecinos(30, [10, 40, 20, 30]), 1.2);     // mediana 25 (cuatro vecinos)
});

test('excesoSobreVecinos: con menos de cuatro vecinos no hay dato y la lista no se altera', () => {
  assert.equal(base.excesoSobreVecinos(300, [100, 100, 100]), null);
  const vecinos = [30, 10, 20, 40];
  base.excesoSobreVecinos(1, vecinos);
  assert.deepEqual(vecinos, [30, 10, 20, 40]);
});

test('excesoEnVentana: compara con las claves de ±ventana que existan, sin la propia, y sin dato si falta la clave o hay pocos vecinos', () => {
  const serie = { 1: 10, 2: 10, 3: 30, 4: 10, 5: 10, 9: 99 };
  const valorDe = (k) => serie[k];
  assert.equal(base.excesoEnVentana(valorDe, 3, 2), 3);        // vecinos 1, 2, 4 y 5: mediana 10
  assert.equal(base.excesoEnVentana(valorDe, 3, 1), null);     // solo dos vecinos
  assert.equal(base.excesoEnVentana(valorDe, 7, 5), null);     // la clave no está
  assert.equal(base.excesoEnVentana(valorDe, 1, 3), null);     // en el extremo faltan vecinos
});

test('comprobarSexo acepta M, F y T y lanza RangeError con otra cosa', () => {
  ['M', 'F', 'T'].forEach((s) => assert.doesNotThrow(() => base.comprobarSexo(s)));
  assert.throws(() => base.comprobarSexo('X'), RangeError);
  assert.throws(() => base.comprobarSexo('t'), /debe ser uno de M, F, T/);
});
