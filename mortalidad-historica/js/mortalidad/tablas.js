/*
 * Las tablas en columnas { columnas: [...], filas: [[...], ...] }, como las incrusta generar_tabla.py en la página, y
 * unos lectores de sus campos.
 */
(function (M) {
  'use strict';

  function objetos(tabla) {
    return tabla.filas.map(function (fila) {
      var o = {};
      tabla.columnas.forEach(function (c, i) { o[c] = fila[i]; });
      return o;
    });
  }

  // {nombre de columna: posición} de una tabla {columnas, filas}.
  function columnasDe(tabla) {
    var indices = {};
    tabla.columnas.forEach(function (nombre, i) { indices[nombre] = i; });
    return indices;
  }

  // El número de un campo, o null si está vacío.
  function numeroOpcional(valor) {
    return valor === '' || valor === null || valor === undefined ? null : Number(valor);
  }

  // `filas(nombre)`: la tabla `nombre` de `tablas` leída como objetos, una vez cada una.
  function lectorDe(tablas) {
    var objetosDe = {};
    return function (nombre) { return objetosDe[nombre] || (objetosDe[nombre] = objetos(tablas[nombre])); };
  }

  M.tablas = { objetos: objetos, columnasDe: columnasDe, numeroOpcional: numeroOpcional, lectorDe: lectorDe };
})(typeof module === 'object' && module.exports ? require('./registro.js') : (globalThis.MortalidadModulos = globalThis.MortalidadModulos || {}));
