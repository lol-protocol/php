#!/usr/bin/env node
/*
 * Genera lo que se deriva de datos/estatico/modelo.json y de js/efemerides.js, en datos/generado/:
 *   - modelo.js: la copia del modelo que carga el navegador (que abre index.html sin servidor, sin fetch);
 *   - vectores.json: las respuestas de JS que el port a PHP tiene que repetir (php/pruebas/ejecutar.php).
 *
 * Uso, desde la carpeta efemerides/:
 *   node herramientas/generar.js              escribe los dos archivos
 *   node herramientas/generar.js --comprobar  no escribe: sale con 1 si alguno no está al día; con 2 si el argumento no se conoce
 */
'use strict';

var fs = require('fs');
var path = require('path');
var textoDelModeloParaElNavegador = require('./generar/modelo-navegador.js');
var vectoresDe = require('./generar/vectores/index.js');

var RAIZ = path.join(__dirname, '..');
var RUTAS = {
  modelo: path.join(RAIZ, 'datos', 'estatico', 'modelo.json'),
  modeloParaElNavegador: path.join(RAIZ, 'datos', 'generado', 'modelo.js'),
  vectores: path.join(RAIZ, 'datos', 'generado', 'vectores.json')
};

function leerSiExiste(ruta) { return fs.existsSync(ruta) ? fs.readFileSync(ruta, 'utf8') : null; }

function leerArgumentos() {
  var args = process.argv.slice(2);
  var desconocidos = args.filter(function (a) { return a !== '--comprobar'; });
  if (desconocidos.length) {
    console.error('Argumento desconocido: ' + desconocidos.join(' ') + '\nUso: node herramientas/generar.js [--comprobar]');
    process.exit(2);
  }
  return { comprobar: args.indexOf('--comprobar') !== -1 };
}

function principal() {
  var comprobar = leerArgumentos().comprobar;
  var modelo = JSON.parse(fs.readFileSync(RUTAS.modelo, 'utf8'));
  var textoModelo = textoDelModeloParaElNavegador(modelo);

  // efemerides.js lee datos/generado/modelo.js del disco: se escribe antes de cargarlo (con --comprobar, se compara aparte).
  var modeloEnDisco = leerSiExiste(RUTAS.modeloParaElNavegador);
  if (!comprobar && modeloEnDisco !== textoModelo) fs.writeFileSync(RUTAS.modeloParaElNavegador, textoModelo);

  var Efemerides = require(path.join(RAIZ, 'js', 'efemerides.js'));
  var textoVectores = JSON.stringify(vectoresDe(Efemerides), null, 1) + '\n';

  if (!comprobar) {
    fs.writeFileSync(RUTAS.vectores, textoVectores);
    console.log('Escritos datos/generado/modelo.js y datos/generado/vectores.json.');
    return;
  }
  var fallos = [];
  if (modeloEnDisco !== textoModelo) fallos.push('datos/generado/modelo.js no está al día con datos/estatico/modelo.json');
  if (leerSiExiste(RUTAS.vectores) !== textoVectores) fallos.push('datos/generado/vectores.json no está al día con js/efemerides.js');
  if (fallos.length) {
    console.error(fallos.join('\n') + '\nCorre «node herramientas/generar.js» y sube lo que cambie.');
    process.exit(1);
  }
  console.log('datos/generado/modelo.js y datos/generado/vectores.json al día.');
}

principal();
