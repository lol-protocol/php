#!/usr/bin/env node
// Arma src/helpers/common.css a partir de los módulos de src/helpers/common/*.css: common.css es el único
// archivo que cargan las 36 animaciones (<link rel="stylesheet" href="../helpers/common.css">), así que no
// se toca su nombre ni su ruta; lo que cambia es que el código fuente vive partido por responsabilidad.
//
// Uso:
//   node bin/build-common-css.js              escribe src/helpers/common.css
//   node bin/build-common-css.js --comprobar  falla si common.css no está al día con los módulos

import { readFileSync, writeFileSync, existsSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const raiz = join(dirname(fileURLToPath(import.meta.url)), '..');
const dirModulos = join(raiz, 'src', 'helpers', 'common');
const destino = join(raiz, 'src', 'helpers', 'common.css');

// Orden de carga: variables primero (las usan casi todos los demás), accesibilidad justo después para que
// nada la pise, reset y body, el panel/botón/layouts de cada página, los gradientes 3D y por último las
// utilidades de animación con sus @keyframes.
const MODULOS = [
    'tokens.css',
    'accessibility.css',
    'base.css',
    'chrome.css',
    'gradients.css',
    'animations.css',
];

function construir() {
    const partes = MODULOS.map(nombre => readFileSync(join(dirModulos, nombre), 'utf8').trimEnd());
    return partes.join('\n\n') + '\n';
}

const contenido = construir();

if (process.argv.includes('--comprobar')) {
    const actual = existsSync(destino) ? readFileSync(destino, 'utf8') : null;
    if (actual !== contenido) {
        console.log('src/helpers/common.css no está al día: corre node bin/build-common-css.js');
        process.exit(1);
    }
    console.log('src/helpers/common.css al día');
    process.exit(0);
}

writeFileSync(destino, contenido);
console.log(`src/helpers/common.css: ${MODULOS.length} módulos`);
