#!/usr/bin/env node
// Arma src/helpers/common.js a partir de los módulos de src/helpers/common/*.js: common.js es el único
// archivo que cargan las 36 animaciones (<script src="../helpers/common.js">), así que no se toca su
// nombre ni su ruta; lo que cambia es que el código fuente vive partido por responsabilidad.
//
// Uso:
//   node bin/build-common.js              escribe src/helpers/common.js
//   node bin/build-common.js --comprobar  falla si common.js no está al día con los módulos

import { readFileSync, writeFileSync, existsSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const raiz = join(dirname(fileURLToPath(import.meta.url)), '..');
const dirModulos = join(raiz, 'src', 'helpers', 'common');
const destino = join(raiz, 'src', 'helpers', 'common.js');

// Orden de lectura humana: alternadores, DOM/ventana, física, ciclo de animación, visuales, patrones.
const MODULOS = [
    'toggles.js',
    'dom.js',
    'physics.js',
    'animation-manager.js',
    'visuals.js',
    'patterns.js',
    'svg-patterns.js',
];

function construir() {
    const partes = MODULOS.map(nombre => readFileSync(join(dirModulos, nombre), 'utf8').trimEnd());
    return '// Utilidades Compartidas\n'
        + '// GENERADO por bin/build-common.js a partir de src/helpers/common/*.js — no editar a mano.\n\n'
        + partes.join('\n\n') + '\n';
}

const contenido = construir();

if (process.argv.includes('--comprobar')) {
    const actual = existsSync(destino) ? readFileSync(destino, 'utf8') : null;
    if (actual !== contenido) {
        console.log('src/helpers/common.js no está al día: corre node bin/build-common.js');
        process.exit(1);
    }
    console.log('src/helpers/common.js al día');
    process.exit(0);
}

writeFileSync(destino, contenido);
console.log(`src/helpers/common.js: ${MODULOS.length} módulos`);
