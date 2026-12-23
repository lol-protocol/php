#!/usr/bin/env node
// Arma src/helpers/common.css a partir de los módulos de src/helpers/common/*.css: common.css es el único
// archivo que cargan las 36 animaciones (<link rel="stylesheet" href="../helpers/common.css">), así que no
// se toca su nombre ni su ruta; lo que cambia es que el código fuente vive partido por responsabilidad.
//
// Uso:
//   node bin/build-common-css.js              escribe src/helpers/common.css
//   node bin/build-common-css.js --comprobar  falla si common.css no está al día con los módulos

import { armarComun } from './armar-comun.js';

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

armarComun({
    nombre: 'common.css',
    script: 'build-common-css.js',
    modulos: MODULOS,
});
