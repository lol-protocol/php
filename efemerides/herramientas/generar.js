#!/usr/bin/env node
/*
 * Genera lo que se deriva de datos/estatico/ y de js/efemerides.js, en datos/generado/:
 *   - modelo.js y adopcion.js: las copias de modelo.json y adopcion-gregoriano.json que carga el navegador (que abre
 *     index.html sin servidor, sin fetch);
 *   - vectores.json: las respuestas de JS que el port a PHP tiene que repetir (php/pruebas/ejecutar.php).
 *
 * Uso, desde la carpeta efemerides/:
 *   node herramientas/generar.js              escribe los archivos
 *   node herramientas/generar.js --comprobar  no escribe: sale con 1 si alguno no está al día; con 2 si el argumento no se conoce
 */
'use strict';

var fs = require('fs');
var path = require('path');
var textoDelModulo = require('./generar/modulo-navegador.js');
var vectoresDe = require('./generar/vectores/index.js');

var RAIZ = path.join(__dirname, '..');
var COPIAS = [
  { origen: 'modelo.json', destino: 'modelo.js', global: 'EfemeridesDatos' },
  { origen: 'adopcion-gregoriano.json', destino: 'adopcion.js', global: 'EfemeridesAdopcion' }
];

function generado(nombre) { return path.join(RAIZ, 'datos', 'generado', nombre); }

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

/** Escribe `texto` en datos/generado/`nombre`, o, con --comprobar, apunta en `fallos` que no está al día. */
function escribirOComprobar(nombre, texto, desde, comprobar, fallos) {
  if (leerSiExiste(generado(nombre)) === texto) return;
  if (comprobar) fallos.push('datos/generado/' + nombre + ' no está al día con ' + desde);
  else fs.writeFileSync(generado(nombre), texto);
}

function principal() {
  var comprobar = leerArgumentos().comprobar;
  var fallos = [];
  COPIAS.forEach(function (c) {
    var datos = JSON.parse(fs.readFileSync(path.join(RAIZ, 'datos', 'estatico', c.origen), 'utf8'));
    escribirOComprobar(c.destino, textoDelModulo(c.origen, c.global, datos), 'datos/estatico/' + c.origen, comprobar, fallos);
  });

  // efemerides.js lee datos/generado/modelo.js del disco: se carga después de escribirlo (con --comprobar, ya se comparó).
  var Efemerides = require(path.join(RAIZ, 'js', 'efemerides.js'));
  var textoVectores = JSON.stringify(vectoresDe(Efemerides), null, 1) + '\n';
  escribirOComprobar('vectores.json', textoVectores, 'js/efemerides.js', comprobar, fallos);

  if (fallos.length) {
    console.error(fallos.join('\n') + '\nCorre «node herramientas/generar.js» y sube lo que cambie.');
    process.exit(1);
  }
  console.log('datos/generado/ al día' + (comprobar ? '.' : ' (escrito lo que había cambiado).'));
}

principal();
