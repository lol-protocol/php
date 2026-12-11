'use strict';

// Los módulos que salieron de generador.js (azar, estilos, baterias, progresiones, patrones,
// voces): cada uno carga por su cuenta, y generador.js re-exporta exactamente lo mismo que
// antes, para que nada de afuera note la partición.

const test = require('node:test');
const assert = require('node:assert/strict');

const G = require('../js/generador.js');
const Azar = require('../js/azar.js');
const Estilos = require('../js/estilos.js');
const Baterias = require('../js/baterias.js');
const Progresiones = require('../js/progresiones.js');
const Patrones = require('../js/patrones.js');
const Voces = require('../js/voces.js');

test('cada módulo exporta lo que dice su cabecera', () => {
  assert.deepEqual(Object.keys(Azar).sort(), ['crearAzar', 'semillaDeTexto']);
  assert.deepEqual(Object.keys(Estilos), ['ESTILOS']);
  assert.deepEqual(Object.keys(Baterias).sort(), ['BATERIAS', 'SUAVIDAD_BATERIA', 'VEL_BATERIA']);
  assert.deepEqual(Object.keys(Progresiones).sort(), [
    'CADENCIAS', 'GRADO_MAX', 'GRADO_MIN', 'MODOS_COLOR', 'PROGRESIONES', 'PROGRESIONES_MODALES', 'ROTULO_MODO',
  ]);
  assert.deepEqual(Object.keys(Patrones).sort(), ['patronAcordes', 'patronArpegio', 'patronBajo']);
  assert.deepEqual(Object.keys(Voces).sort(), [
    'acordeEnLista', 'centrar', 'cercaDeTonica', 'conducir', 'esTiempoFuerte', 'eventosDeMidi', 'notaDeAcordeCercana',
  ]);
});

test('generador.js re-exporta los mismos objetos y funciones que los módulos', () => {
  assert.equal(G.crearAzar, Azar.crearAzar);
  assert.equal(G.semillaDeTexto, Azar.semillaDeTexto);
  assert.equal(G.ESTILOS, Estilos.ESTILOS);
  assert.equal(G.GRADO_MIN, Progresiones.GRADO_MIN);
  assert.equal(G.GRADO_MAX, Progresiones.GRADO_MAX);
  assert.equal(G.conducir, Voces.conducir);
  assert.equal(G.eventosDeMidi, Voces.eventosDeMidi);
});

test('la API pública de generador.js no perdió ni ganó nombres', () => {
  assert.deepEqual(Object.keys(G).sort(), [
    'ESTILOS', 'GRADO_MAX', 'GRADO_MIN', 'Generador', 'VERSION', 'conducir', 'crearAzar', 'entrenar',
    'eventosDeMidi', 'semillaDeTexto',
  ]);
});

test('el azar con semilla es determinista y no se repite con otra semilla', () => {
  const a = Azar.crearAzar(42);
  const b = Azar.crearAzar(42);
  const c = Azar.crearAzar(43);
  const sa = [a.num(), a.num(), a.num()];
  assert.deepEqual(sa, [b.num(), b.num(), b.num()]);
  assert.notDeepEqual(sa, [c.num(), c.num(), c.num()]);
  assert.equal(Azar.semillaDeTexto('mismo'), Azar.semillaDeTexto('mismo'));
  assert.notEqual(Azar.semillaDeTexto('uno'), Azar.semillaDeTexto('otro'));
});
