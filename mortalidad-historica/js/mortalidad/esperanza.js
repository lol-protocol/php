/*
 * La esperanza de vida restante, su banda y la supervivencia por país, año, edad y sexo (consultas_esperanza.py), de
 * los períodos de la tabla `esperanza_vida`. `crear(tablas)` devuelve las consultas y `periodos(clave)`, que usa perfiles.js.
 */
(function (M) {
  'use strict';

  var B = M.base, T = M.tablas;

  // El período [desde, hasta, …] de `lista` que contiene `anio`, o null.
  function periodoQueContiene(lista, anio) {
    for (var i = 0; i < lista.length; i++) {
      if (lista[i][0] <= anio && anio <= lista[i][1]) return lista[i];
    }
    return null;
  }

  function crear(tablas) {
    var indice = null;

    // Los períodos de «código|sexo|edad», armados la primera vez que se piden.
    function periodos(clave) {
      if (indice === null) {
        indice = {};
        var tabla = tablas.esperanza_vida;
        var columnas = T.columnasDe(tabla);
        tabla.filas.forEach(function (fila) {
          var claveDeFila = fila[columnas.codigo] + '|' + fila[columnas.sexo] + '|' + Number(fila[columnas.edad]);
          var bajo = T.numeroOpcional(fila[columnas.incertidumbre_baja]);
          (indice[claveDeFila] = indice[claveDeFila] || []).push([
            Number(fila[columnas.desde]), Number(fila[columnas.hasta]), Number(fila[columnas.esperanza_restante]),
            T.numeroOpcional(fila[columnas.supervivencia_hasta_edad]),
            bajo === null ? null : [bajo, Number(fila[columnas.incertidumbre_alta])]]);
        });
      }
      return indice[clave] || [];
    }

    function periodoQueCubre(codigo, anio, edad, sexo) {
      B.comprobarSexo(sexo);
      return periodoQueContiene(periodos(codigo + '|' + sexo + '|' + edad), anio);
    }

    // Una cifra del período que cubre el año: `posicion` 2 es la esperanza, 3 la supervivencia y 4 la banda.
    function dePeriodo(posicion, edadPorOmision) {
      return function (codigo, anio, edad, sexo) {
        var p = periodoQueCubre(codigo, anio, B.porOmision(edad, edadPorOmision), B.porOmision(sexo, 'T'));
        return p === null ? null : p[posicion];
      };
    }

    return {
      periodos: periodos,
      esperanzaRestante: dePeriodo(2, 0),
      // (bajo, alto) de esperanzaRestante, o null: desde 1950 es la discrepancia entre fuentes; antes, un supuesto.
      bandaEsperanza: dePeriodo(4, 0),
      supervivencia: dePeriodo(3, 5),
    };
  }

  M.esperanza = { crear: crear, periodoQueContiene: periodoQueContiene };
})(typeof module === 'object' && module.exports ? require('./registro.js') : (globalThis.MortalidadModulos = globalThis.MortalidadModulos || {}));
