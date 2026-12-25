#!/usr/bin/env node
// Arma src/helpers/common.js a partir de los módulos de src/helpers/common/*.js: common.js es el único
// archivo que cargan las 36 animaciones (<script src="../helpers/common.js">), así que no se toca su
// nombre ni su ruta; lo que cambia es que el código fuente vive partido por responsabilidad.
//
// Uso:
//   node bin/build-common.js              escribe src/helpers/common.js
//   node bin/build-common.js --comprobar  falla si common.js no está al día con los módulos

import { armarComun } from './armar-comun.js';

// Orden de lectura humana: alternadores, DOM/ventana, física, ciclo de animación, visuales, patrones.
const MODULOS = [
    'toggles.js',
    'sequence-toggle.js',
    'toggle-variants.js',
    'dom.js',
    'physics.js',
    'bouncing-ball.js',
    'animation-manager.js',
    'visuals.js',
    'patterns.js',
    'svg-patterns.js',
    'gears.js',
];

armarComun({
    nombre: 'common.js',
    script: 'build-common.js',
    modulos: MODULOS,
    cabecera: '// Utilidades Compartidas\n'
        + '// GENERADO por bin/build-common.js a partir de src/helpers/common/*.js — no editar a mano.\n\n',
});
