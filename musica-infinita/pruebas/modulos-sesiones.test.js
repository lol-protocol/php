'use strict';

// sesiones.js se partió en cinco módulos (saneado, favoritos, historial, listas y archivo).
// Cada uno carga por su cuenta y sesiones.js expone la misma API de siempre, con las mismas
// funciones que cada módulo define.

const test = require('node:test');
const assert = require('node:assert/strict');

const Sesiones = require('../js/sesiones.js');
const Saneado = require('../js/sesiones-saneado.js');
const Favoritos = require('../js/sesiones-favoritos.js');
const Historial = require('../js/sesiones-historial.js');
const Listas = require('../js/sesiones-listas.js');
const Archivo = require('../js/sesiones-archivo.js');

const POR_MODULO = {
  saneado: [Saneado, ['FORMATO', 'GENERACION', 'MAX', 'VERSION_FORMATO', 'mismaConfiguracion', 'nuevoId', 'sanearAjustes', 'sanearAjustesApp', 'sanearPistas']],
  favoritos: [Favoritos, ['agregarFavorito', 'crearFavorito', 'quitarFavorito', 'renombrarFavorito', 'validarFavorito']],
  historial: [Historial, ['duracionCorrida', 'registrarSeccion', 'validarCorrida']],
  listas: [Listas, ['agregarItem', 'crearLista', 'moverItem', 'nuevaReproduccion', 'quitarItem', 'resolverItems', 'siguiente', 'validarLista']],
  archivo: [Archivo, ['aBase64', 'deBase64', 'exportarSesion', 'fusionar', 'importarSesion']],
};

test('cada módulo de sesiones exporta lo suyo y sesiones.js lo re-exporta idéntico', () => {
  const vistos = [];
  for (const [nombre, [modulo, claves]] of Object.entries(POR_MODULO)) {
    for (const k of claves) {
      assert.ok(k in modulo, nombre + ': falta ' + k);
      assert.equal(Sesiones[k], modulo[k], k);
      vistos.push(k);
    }
  }
  assert.deepEqual(Object.keys(Sesiones).sort(), vistos.sort());
});
