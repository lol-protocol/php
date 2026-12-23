'use strict';

// Carga módulos de js/ que son solo de navegador (sin require) en un contexto aislado, uno tras
// otro y en el orden que se pida (el de index.html), sobre una `ventana` falsa.

const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

/** Carga `nombres` en `ventana` y la devuelve; `alCargar(nombre)` se llama después de cada uno. */
function cargar(ventana, nombres, alCargar) {
  ventana.window = ventana;
  const contexto = vm.createContext(ventana);
  for (const nombre of nombres) {
    // sin filename a propósito: así la cobertura no cuenta estos archivos de navegador
    vm.runInContext(fs.readFileSync(path.join(__dirname, '..', '..', 'js', nombre + '.js'), 'utf8'), contexto);
    if (alCargar) alCargar(nombre);
  }
  return ventana;
}

module.exports = { cargar: cargar };
