'use strict';

// Caché con tope y expulsión del menos usado: es lo que impide que la GPU acumule texturas sin límite.

const test = require('node:test');
const assert = require('node:assert/strict');

const { crearCacheLru } = require('../../js/nucleo/cache.js');

test('guarda y devuelve valores; lo que no está da undefined', () => {
  const c = crearCacheLru(3);
  c.poner('a', 1);
  assert.equal(c.obtener('a'), 1);
  assert.equal(c.obtener('z'), undefined);
  assert.equal(c.tiene('a'), true);
  assert.equal(c.tiene('z'), false);
});

test('nunca pasa del tope: expulsa el menos usado y avisa con su clave y su valor', () => {
  const expulsados = [];
  const c = crearCacheLru(2, (k, v) => expulsados.push([k, v]));
  c.poner('a', 1);
  c.poner('b', 2);
  c.poner('c', 3);
  assert.equal(c.tamano, 2);
  assert.deepEqual(expulsados, [['a', 1]]);
  assert.deepEqual(c.claves(), ['b', 'c']);
});

/** Una caché con tope 2, ya llena con 'a' y 'b', y la lista de lo que va expulsando. */
function cacheConDos() {
  const expulsados = [];
  const c = crearCacheLru(2, (k) => expulsados.push(k));
  c.poner('a', 1);
  c.poner('b', 2);
  return { c, expulsados };
}

test('leer una entrada la salva: la menos usada pasa a ser otra', () => {
  const { c, expulsados } = cacheConDos();
  c.obtener('a');        // 'a' pasa a ser la más reciente
  c.poner('c', 3);       // debe salir 'b'
  assert.deepEqual(expulsados, ['b']);
  assert.deepEqual(c.claves(), ['a', 'c']);
});

test('volver a poner una clave existente no la duplica ni expulsa nada', () => {
  const { c, expulsados } = cacheConDos();
  c.poner('a', 10);
  assert.equal(c.tamano, 2);
  assert.equal(c.obtener('a'), 10);
  assert.deepEqual(expulsados, []);
});

test('recorrer 52 astros con un tope de 8 deja siempre 8 como mucho y libera 44', () => {
  let liberados = 0;
  const c = crearCacheLru(8, () => { liberados++; });
  for (let i = 0; i < 52; i++) {
    c.poner('astro' + i, i);
    assert.ok(c.tamano <= 8, `tamaño ${c.tamano} en el paso ${i}`);
  }
  assert.equal(c.tamano, 8);
  assert.equal(liberados, 44);
  assert.equal(c.tiene('astro51'), true, 'el último visto sigue');
  assert.equal(c.tiene('astro0'), false, 'el primero ya salió');
});

test('vaciar no llama a alExpulsar: los recursos ya no existen (contexto WebGL perdido)', () => {
  let llamadas = 0;
  const c = crearCacheLru(3, () => { llamadas++; });
  c.poner('a', 1);
  c.poner('b', 2);
  c.vaciar();
  assert.equal(c.tamano, 0);
  assert.equal(llamadas, 0);
});

test('un tope menor que 1 es un error, no una caché que expulsa todo al instante', () => {
  for (const malo of [0, -1, NaN, undefined]) {
    assert.throws(() => crearCacheLru(malo), /al menos 1/, String(malo));
  }
});

test('con tope 1, la entrada recién puesta nunca se expulsa a sí misma', () => {
  const c = crearCacheLru(1);
  c.poner('a', 1);
  c.poner('b', 2);
  assert.equal(c.obtener('b'), 2);
  assert.equal(c.tiene('a'), false);
});
