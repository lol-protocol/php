'use strict';

// app.js se partió en módulos app-*.js que comparten el espacio AppMusica (solo navegador).
// Se cargan en un contexto aislado, en el orden de index.html, con los globales de los demás
// scripts reemplazados por objetos vacíos, y se comprueba que AppMusica quede con todo lo que
// los otros módulos y app.js necesitan.

const test = require('node:test');
const assert = require('node:assert/strict');
const { cargar: cargarModulos } = require('./ayudas/modulos.js');
const Saneado = require('../js/sesiones-saneado.js');

const ORDEN = ['comun', 'dom', 'app-estado', 'app-biblioteca', 'app-lista', 'app-soundfont', 'app-info', 'app-sonido', 'app-ajustes', 'app-pantalla', 'app-gestos', 'app-interfaz', 'app'];

const ESPERADO = {
  'app-estado': ['$', 'AJUSTES_POR_OMISION', 'cargarAjustes', 'estado', 'guardarAjustes'],
  'app-biblioteca': ['agregarCancion', 'cancionesActivas', 'cargarArchivos', 'cargarBiblioteca', 'elegirPista', 'fijarPista', 'guardarApagados'],
  'app-lista': ['contar', 'pintarLista'],
  'app-soundfont': ['quitarSoundFont', 'usarSoundFont'],
  'app-info': ['mostrarInfos', 'pintarInfo'],
  'app-gestos': ['ligarGestos'],
  'app-sonido': ['actualizarGenerador', 'alternar', 'crearGenerador', 'iniciarAudio', 'menosMovimiento', 'programar', 'reiniciarConSemilla', 'semillaActual', 'siguienteSeccion', 'tocarMidi', 'volverAInfinito'],
  'app-ajustes': ['CLAVES_GENERACION', 'agregarMidiImportado', 'ajustesApp', 'aplicarAjustesApp', 'aplicarConfiguracion', 'cambiarVisual', 'configuracionActual', 'ponerAjuste'],
  'app-pantalla': ['ATAJOS', 'alternarSilencio', 'avisar', 'cambiarVolumen', 'controles', 'descargar', 'enlazarRango', 'marcarTodas', 'ocultarPanel', 'pantallaCompleta'],
  'app-interfaz': ['alternarGrabacion', 'exportarAudio', 'iniciarInterfaz'],
};

function cargar() {
  const ventana = { Almacen: { BD: {} }, document: { addEventListener() {} } };
  const vistos = new Set();
  const nuevos = {};
  cargarModulos(ventana, ORDEN, (nombre) => {
    const actuales = Object.keys(ventana.AppMusica || {});
    nuevos[nombre] = actuales.filter((k) => !vistos.has(k)).sort();
    actuales.forEach((k) => vistos.add(k));
  });
  return { ventana, nuevos };
}

test('cada módulo de app deja en AppMusica lo que le toca', () => {
  const { nuevos } = cargar();
  for (const [nombre, claves] of Object.entries(ESPERADO)) {
    assert.deepEqual(nuevos[nombre], claves.slice().sort(), nombre);
  }
});

test('cargarAjustes devuelve cada valor guardado a los mismos rangos que usan las sesiones', () => {
  const guardado = { volumen: 7, fidelidad: -1, tempo: 0.1, reverb: 9, contra: 0.25, estilo: 'no-existe', modoVisual: 'raro', bits: '32' };
  const ventana = {
    document: { addEventListener() {} },
    Almacen: { cargarAjustes: (a) => Object.assign(a, guardado) },
    Generador: { ESTILOS: { pop: {} } },
    Visualizador: { MODOS: ['milkdrop', 'espectro'] },
    SesionesSaneado: Saneado,
  };
  cargarModulos(ventana, ['app-estado']);
  ventana.AppMusica.cargarAjustes();
  const a = ventana.AppMusica.estado.ajustes;
  assert.deepEqual([a.volumen, a.fidelidad, a.tempo, a.reverb, a.contra], [1, 0, 0.6, 1.2, 0.25]);
  assert.deepEqual([a.estilo, a.modoVisual, a.bits], ['auto', 'milkdrop', '16']);
  for (const k of Object.keys(Saneado.RANGOS)) assert.equal(typeof ventana.AppMusica.AJUSTES_POR_OMISION[k], 'number', k);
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
