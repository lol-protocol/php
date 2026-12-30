'use strict';

// almacen.js se partió en dos módulos (almacen-bd para IndexedDB y almacen-local para
// localStorage). Son de navegador: se cargan en un contexto aislado, en el orden de index.html,
// con un localStorage falso, y se comprueba que Almacen siga ofreciendo la misma API.

const test = require('node:test');
const assert = require('node:assert/strict');
const { cargar: cargarModulos } = require('./ayudas/modulos.js');

function cargar() {
  const datos = new Map();
  const localStorage = {
    getItem: (k) => (datos.has(k) ? datos.get(k) : null),
    setItem: (k, v) => datos.set(k, String(v)),
  };
  return cargarModulos({ localStorage }, ['comun', 'almacen-bd', 'almacen-local', 'almacen']);
}

test('Almacen conserva la misma API de siempre', () => {
  const A = cargar().Almacen;
  assert.deepEqual(Object.keys(A).sort(), [
    'BD', 'cargarAjustes', 'cargarApagados', 'cargarPistas', 'cargarPresets', 'cargarSesiones',
    'guardarAjustes', 'guardarApagados', 'guardarPistas', 'guardarPresets', 'guardarSesiones',
  ]);
  assert.equal(typeof A.BD.abrir, 'function');
});

test('lo que se guarda en localStorage se vuelve a leer', () => {
  const A = cargar().Almacen;
  // los objetos nacen en el contexto aislado: se copian por JSON para compararlos con deepEqual
  const copia = (x) => JSON.parse(JSON.stringify(x));
  A.guardarApagados(['a', 'b']);
  assert.deepEqual(copia(A.cargarApagados()), ['a', 'b']);
  A.guardarSesiones({ favoritos: [1] });
  assert.deepEqual(copia(A.cargarSesiones()), { favoritos: [1] });
  assert.deepEqual(copia(A.cargarPresets()), []);
});

test('si IndexedDB falla al abrir, la siguiente vez se vuelve a intentar', async () => {
  const ventana = cargar();
  const BD = ventana.Almacen.BD;
  await assert.rejects(BD.abrir(), /Sin IndexedDB/); // el contexto de la prueba no trae IndexedDB
  await Promise.resolve(); // deja que se olvide el intento fallido
  const abierta = {};
  ventana.indexedDB = {
    open: () => {
      const r = { result: abierta, objectStoreNames: { contains: () => true } };
      Promise.resolve().then(() => r.onsuccess());
      return r;
    },
  };
  assert.equal(await BD.abrir(), abierta);
  assert.equal(await BD.abrir(), abierta, 'ya abierta, se reutiliza');
});

test('guardar dice si cupo: sin espacio en localStorage devuelve false', () => {
  const lleno = { getItem: () => null, setItem: () => { throw new Error('QuotaExceededError'); } };
  const A = cargarModulos({ localStorage: lleno }, ['comun', 'almacen-bd', 'almacen-local', 'almacen']).Almacen;
  assert.equal(A.guardarSesiones({}), false);
  assert.equal(A.guardarPresets([]), false, 'los ajustes de la MilkDrop también avisan, como las sesiones');
  assert.equal(cargar().Almacen.guardarPresets([]), true);
});
