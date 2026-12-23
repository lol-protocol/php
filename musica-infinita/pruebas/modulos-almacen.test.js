'use strict';

// almacen.js se partió en dos módulos (almacen-bd para IndexedDB y almacen-local para
// localStorage). Son de navegador: se cargan en un contexto aislado, en el orden de index.html,
// con un localStorage falso, y se comprueba que Almacen siga ofreciendo la misma API.

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

function cargar() {
  const datos = new Map();
  const ventana = {
    localStorage: {
      getItem: (k) => (datos.has(k) ? datos.get(k) : null),
      setItem: (k, v) => datos.set(k, String(v)),
    },
  };
  ventana.window = ventana;
  const contexto = vm.createContext(ventana);
  for (const nombre of ['almacen-bd', 'almacen-local', 'almacen']) {
    // sin filename a propósito: así la cobertura no cuenta estos archivos de navegador
    vm.runInContext(fs.readFileSync(path.join(__dirname, '..', 'js', nombre + '.js'), 'utf8'), contexto);
  }
  return ventana;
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
