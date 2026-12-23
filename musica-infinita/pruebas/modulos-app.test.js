'use strict';

// app.js se partió en módulos app-*.js que comparten el espacio AppMusica (solo navegador).
// Se cargan en un contexto aislado, en el orden de index.html, con los globales de los demás
// scripts reemplazados por objetos vacíos, y se comprueba que AppMusica quede con todo lo que
// los otros módulos y app.js necesitan.

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const ORDEN = ['utilidades', 'app-estado', 'app-biblioteca', 'app-sonido', 'app-ajustes', 'app-pantalla', 'app-interfaz', 'app'];

const ESPERADO = {
  'app-estado': ['$', 'AJUSTES_POR_OMISION', 'cargarAjustes', 'estado', 'guardarAjustes'],
  'app-biblioteca': ['agregarCancion', 'cancionesActivas', 'cargarArchivos', 'cargarBiblioteca', 'contar', 'elegirPista', 'fijarPista', 'guardarApagados', 'pintarLista'],
  'app-sonido': ['actualizarGenerador', 'alternar', 'crearGenerador', 'iniciarAudio', 'menosMovimiento', 'mostrarInfos', 'pintarInfo', 'programar', 'quitarSoundFont', 'reiniciarConSemilla', 'semillaActual', 'siguienteSeccion', 'tocarMidi', 'usarSoundFont', 'volverAInfinito'],
  'app-ajustes': ['CLAVES_GENERACION', 'agregarMidiImportado', 'ajustesApp', 'aplicarAjustesApp', 'aplicarConfiguracion', 'cambiarVisual', 'configuracionActual', 'ponerAjuste'],
  'app-pantalla': ['ATAJOS', 'alternarSilencio', 'avisar', 'cambiarVolumen', 'controles', 'descargar', 'enlazarRango', 'marcarTodas', 'ocultarPanel', 'pantallaCompleta'],
  'app-interfaz': ['exportarAudio', 'iniciarInterfaz'],
};

function cargar() {
  const ventana = { Almacen: { BD: {} }, document: { addEventListener() {} } };
  ventana.window = ventana;
  const contexto = vm.createContext(ventana);
  const vistos = new Set();
  const nuevos = {};
  for (const nombre of ORDEN) {
    const archivo = path.join(__dirname, '..', 'js', nombre + '.js');
    // sin filename a propósito: así la cobertura no cuenta estos archivos de navegador
    vm.runInContext(fs.readFileSync(archivo, 'utf8'), contexto);
    const actuales = Object.keys(ventana.AppMusica || {});
    nuevos[nombre] = actuales.filter((k) => !vistos.has(k)).sort();
    actuales.forEach((k) => vistos.add(k));
  }
  return { ventana, nuevos };
}

test('cada módulo de app deja en AppMusica lo que le toca', () => {
  const { nuevos } = cargar();
  for (const [nombre, claves] of Object.entries(ESPERADO)) {
    assert.deepEqual(nuevos[nombre], claves.slice().sort(), nombre);
  }
});

test('app.js expone MusicaInfinita para las pruebas del navegador', () => {
  const { ventana } = cargar();
  assert.deepEqual(Object.keys(ventana.MusicaInfinita).sort(), [
    'aplicarConfiguracion', 'cargarArchivos', 'configuracionActual', 'estado', 'exportarAudio', 'siguienteSeccion', 'tocarMidi',
  ]);
  for (const [k, v] of Object.entries(ventana.MusicaInfinita)) {
    assert.ok(v !== undefined, k);
  }
});
