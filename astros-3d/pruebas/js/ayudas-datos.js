'use strict';

// Lo que comparten las pruebas del catálogo: el JSON de datos/estatico/astros.json y sus constantes.

const fs = require('node:fs');
const path = require('node:path');

const RAIZ = path.join(__dirname, '..', '..');
const DATOS = JSON.parse(fs.readFileSync(path.join(RAIZ, 'datos', 'estatico', 'astros.json'), 'utf8'));
const ASTROS = DATOS.astros;
const HEX = /^#[0-9a-f]{6}$/;
const TIPOS_TEXTURA = new Set(['rocoso', 'bandas', 'nubes', 'tierra', 'volcanico', 'hielo', 'estrella']);

module.exports = { DATOS, ASTROS, HEX, TIPOS_TEXTURA };
