#!/usr/bin/env node
'use strict';

// Genera lo que sale de datos/estatico/ (astros.json y nombres.json), sin dependencias (solo Node 22):
//   datos/generado/astros.js           el catálogo con los valores derivados, para el visor (abre sin servidor)
//   datos/generado/nombres.js          los nombres de los astros en 30 idiomas, para el visor
//   datos/generado/caracteristicas.md  la tabla de características, por categoría
//
// Uso:
//   node herramientas/generar.js               escribe los archivos
//   node herramientas/generar.js --comprobar   no escribe; falla si lo committeado no está al día

const fs = require('fs');
const path = require('path');
const { ajustarDerivados } = require('./generar/derivados.js');
const { numero, cientifico, horas } = require('../js/nucleo/formato.js');
const { generarMarkdown } = require('./generar/markdown.js');
const { generarJs, generarNombresJs } = require('./generar/modulo-js.js');

const RAIZ = path.join(__dirname, '..');
const RUTA_DATOS = path.join(RAIZ, 'datos', 'estatico', 'astros.json');
const RUTA_NOMBRES = path.join(RAIZ, 'datos', 'estatico', 'nombres.json');
const RUTA_NOMBRES_JS = path.join(RAIZ, 'datos', 'generado', 'nombres.js');
const RUTA_JS = path.join(RAIZ, 'datos', 'generado', 'astros.js');
const RUTA_MD = path.join(RAIZ, 'datos', 'generado', 'caracteristicas.md');

function leer(ruta) {
  try {
    return fs.readFileSync(ruta, 'utf8');
  } catch {
    return null;
  }
}

const ARGUMENTOS_VALIDOS = ['--comprobar'];

function main() {
  // Un flag mal escrito no debe pasar por «escribir»: en la CI escondería que algo no está al día.
  const desconocidos = process.argv.slice(2).filter(a => !ARGUMENTOS_VALIDOS.includes(a));
  if (desconocidos.length > 0) {
    console.error('Argumento desconocido: ' + desconocidos.join(', ') + '. Uso: node herramientas/generar.js [--comprobar]');
    process.exit(2);
  }
  const comprobar = process.argv.includes('--comprobar');
  const datos = JSON.parse(fs.readFileSync(RUTA_DATOS, 'utf8'));
  const salidas = [
    [RUTA_JS, generarJs(datos)],
    [RUTA_NOMBRES_JS, generarNombresJs(JSON.parse(fs.readFileSync(RUTA_NOMBRES, 'utf8')))],
    [RUTA_MD, generarMarkdown(datos)]
  ];

  if (comprobar) {
    const desactualizados = salidas.filter(([ruta, texto]) => leer(ruta) !== texto).map(([ruta]) => path.relative(RAIZ, ruta));
    if (desactualizados.length > 0) {
      console.error('Desactualizado: ' + desactualizados.join(', ') + '. Corre: node herramientas/generar.js');
      process.exit(1);
    }
    console.log('Al día: datos/generado/astros.js, nombres.js y caracteristicas.md.');
    return;
  }

  for (const [ruta, texto] of salidas) {
    fs.mkdirSync(path.dirname(ruta), { recursive: true });
    fs.writeFileSync(ruta, texto);
    console.log('Escrito: ' + path.relative(RAIZ, ruta));
  }
}

if (require.main === module) {
  main();
} else {
  module.exports = { ajustarDerivados, numero, cientifico, horas, generarMarkdown, generarJs };
}
