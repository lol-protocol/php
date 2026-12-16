'use strict';

// Lo que comparten las pruebas de la lógica de la página (js/pagina.js): una fecha de partida y cómo cambiarle campos.

const E = require('../../js/efemerides.js');
const P = require('../../js/pagina.js');

const base = { anio: '1987', mes: '1', dia: '27', era: 'dC', calendario: 'gregoriano', hora: '', zona: '0', sistema: 'tropical', estiloAntiguo: false };
const con = (cambios) => ({ ...base, ...cambios });

module.exports = { E, P, base, con };
