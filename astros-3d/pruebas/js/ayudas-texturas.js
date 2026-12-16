'use strict';

// Lo que comparten las pruebas de texturas: el catálogo y un tamaño pequeño de textura.

const path = require('node:path');
const fs = require('node:fs');

const RAIZ = path.join(__dirname, '..', '..');
const T = require('../../js/texturas.js');
const DATOS = JSON.parse(fs.readFileSync(path.join(RAIZ, 'datos', 'estatico', 'astros.json'), 'utf8'));
const ASTROS = DATOS.astros;

const ANCHO = 128;
const ALTO = 64;

// Media de un canal (0 = rojo, 1 = verde, 2 = azul) sobre toda la textura.
function mediaCanal(buf, canal) {
  let s = 0;
  const n = buf.length / 4;
  for (let i = 0; i < n; i++) s += buf[i * 4 + canal];
  return s / n;
}

module.exports = { T, ASTROS, ANCHO, ALTO, mediaCanal };
