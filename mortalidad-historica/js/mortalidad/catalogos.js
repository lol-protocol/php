/*
 * Los catálogos: causas de defunción, regiones, epidemias y registro civil (consultas_causas.py).
 * `crear(filas)` recibe el lector de tablas de `tablas.lectorDe` y devuelve las consultas.
 */
(function (M) {
  'use strict';

  var B = M.base, normalizar = M.texto.normalizar, lanzar = B.lanzar;

  function porTexto(a, b) {
    return a < b ? -1 : a > b ? 1 : 0;
  }

  function crear(filas) {
    var porTermino = {};  // {idioma: {término normalizado: sus causas}}: cada idioma se arma la primera vez que se consulta

    function causasPorTermino(idioma) {
      var porId = {}, causas = Object.create(null);
      filas('causas_modernas').forEach(function (c) { porId[c.id] = c; });
      filas('causas_historicas').forEach(function (fila) {
        if (fila.idioma !== idioma) return;
        var clave = normalizar(fila.termino), moderna = porId[fila.causa_id];
        (causas[clave] = causas[clave] || []).push({
          causa_id: fila.causa_id, nombre: moderna.nombre_spa, cie10: moderna.cie10.split(';'), confianza: fila.confianza, nota: fila.nota,
        });
      });
      Object.keys(causas).forEach(function (clave) {
        causas[clave].sort(function (a, b) {
          return B.ORDEN_CONFIANZA[a.confianza] - B.ORDEN_CONFIANZA[b.confianza] || porTexto(a.nombre, b.nombre);
        });
      });
      return causas;
    }

    function causaModerna(termino, idioma) {
      if (B.IDIOMAS.indexOf(idioma) < 0) lanzar('idioma «' + idioma + '»: debe ser un código ISO 639-3');
      var causas = porTermino[idioma] || (porTermino[idioma] = causasPorTermino(idioma));
      // Copias: quien llama puede cambiar lo que recibe sin tocar el índice.
      return (causas[normalizar(termino)] || []).map(function (c) { return Object.assign({}, c, { cie10: c.cie10.slice() }); });
    }

    function regionDe(pais) {
      var paises = filas('paises');
      for (var i = 0; i < paises.length; i++) {
        if (paises[i].codigo === pais) return paises[i].region;
      }
      return null;
    }

    function epidemiasEn(anio, region, pais) {
      region = B.porOmision(region, null);
      pais = B.porOmision(pais, null);
      if (region !== null && B.REGIONES.indexOf(region) < 0) lanzar('región «' + region + '»: no es una de ' + B.REGIONES.join(', '));
      var regionDelPais = null;
      if (pais !== null) {
        regionDelPais = regionDe(pais);
        if (regionDelPais === null) lanzar('país «' + pais + '»: no está en paises.csv');
      }
      var resultado = [];
      filas('epidemias').forEach(function (f) {
        var desde = parseInt(f.desde, 10);
        var hasta = f.hasta === '' ? null : parseInt(f.hasta, 10);
        var regiones = f.regiones.split(';');
        var lista = f.paises.split(';').filter(Boolean);
        if (!(desde <= anio && (hasta === null || anio <= hasta))) return;
        if (region !== null && regiones.indexOf(region) < 0) return;
        if (pais !== null && !(lista.indexOf(pais) >= 0 || (lista.length === 0 && regiones.indexOf(regionDelPais) >= 0))) return;
        resultado.push(Object.assign({}, f, { regiones: regiones, paises: lista }));
      });
      return resultado.sort(function (a, b) {
        return (parseInt(a.desde, 10) - parseInt(b.desde, 10)) || porTexto(a.id, b.id);
      });
    }

    function hitosDe(codigo) {
      return filas('hitos_registro').filter(function (f) { return f.codigo === codigo; })
        .sort(function (a, b) { return parseInt(a.desde, 10) - parseInt(b.desde, 10); });
    }

    return { causaModerna: causaModerna, regionDe: regionDe, epidemiasEn: epidemiasEn, hitosDe: hitosDe };
  }

  M.catalogos = { crear: crear };
})(typeof module === 'object' && module.exports ? require('./registro.js') : (globalThis.MortalidadModulos = globalThis.MortalidadModulos || {}));
