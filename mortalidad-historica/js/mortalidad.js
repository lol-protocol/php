/*
 * Port a JavaScript de consultas.py: las mismas consultas sobre los datos de mortalidad-historica, para la
 * vista web (vista.html) y para quien las quiera en el navegador o en Node. Sin dependencias.
 *
 * Devuelve las mismas respuestas que Python: lo comprueba js/mortalidad.test.js con datos/vectores.json,
 * que genera generar_tabla.py con consultas.py. Ninguna función recibe una persona, una ficha ni un origen.
 *
 * Los datos entran como tablas en columnas: { nombre: { columnas: [...], filas: [[...], ...] } }, que es como
 * generar_tabla.py las incrusta en la página. `crear(tablas)` devuelve un objeto con las consultas.
 *
 * El código está en js/mortalidad/, un módulo por tema (la lista y su orden, en js/mortalidad/modulos.json). En Node este
 * archivo los carga; en vista.html se incrustan todos antes de él, en un solo <script>.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    require('./mortalidad/modulos.json').forEach(function (nombre) { require('./mortalidad/' + nombre + '.js'); });
    module.exports = fabrica(require('./mortalidad/registro.js'));
  } else {
    raiz.Mortalidad = fabrica(raiz.MortalidadModulos);
  }
})(typeof self !== 'undefined' ? self : this, function (M) {
  'use strict';

  function crear(tablas) {
    var catalogos = M.catalogos.crear(M.tablas.lectorDe(tablas));
    var esperanza = M.esperanza.crear(tablas);
    var perfiles = M.perfiles.crear(tablas, esperanza);
    var series = M.series.crear(tablas);
    return {
      causaModerna: catalogos.causaModerna,
      regionDe: catalogos.regionDe,
      epidemiasEn: catalogos.epidemiasEn,
      hitosDe: catalogos.hitosDe,
      esperanzaRestante: esperanza.esperanzaRestante,
      bandaEsperanza: esperanza.bandaEsperanza,
      supervivencia: esperanza.supervivencia,
      probabilidadDeLlegarA: perfiles.probabilidadDeLlegarA,
      supervivientesEsperados: perfiles.supervivientesEsperados,
      fraccionDeMuertesAntesDe: perfiles.fraccionDeMuertesAntesDe,
      edadDeMuertePercentil: perfiles.edadDeMuertePercentil,
      edadesDeMuerteComunes: perfiles.edadesDeMuerteComunes,
      muertesLondres: series.muertesLondres,
      excesoDeMuertesLondres: series.excesoDeMuertesLondres,
      tasasInglaterra: series.tasasInglaterra,
      excesoDeMortalidadInglaterra: series.excesoDeMortalidadInglaterra,
      aniosDeMortalidadAnormalInglaterra: series.aniosDeMortalidadAnormalInglaterra,
    };
  }

  return {
    IDIOMAS: M.base.IDIOMAS, REGIONES: M.base.REGIONES, SEXOS: M.base.SEXOS,
    normalizar: M.texto.normalizar, huella: M.texto.huella, objetos: M.tablas.objetos, crear: crear,
  };
});
