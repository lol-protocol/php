'use strict';

/** Redondea a 9 decimales: lo que se guarda en los vectores (PHP los compara con una tolerancia de 1e-7). */
function redondear(x) { return Math.round(x * 1e9) / 1e9; }

/** Lanza si `llamar` no lanza: un vector «inválido» que no falla es un error del generador, no del código. */
function comprobarQueLanza(llamar, descripcion) {
  var lanzo = false;
  try { llamar(); } catch (e) { lanzo = true; }
  if (!lanzo) throw new Error(descripcion + ' no lanzó');
}

module.exports = { redondear: redondear, comprobarQueLanza: comprobarQueLanza };
