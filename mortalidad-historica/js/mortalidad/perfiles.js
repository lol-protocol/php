/*
 * Edades de muerte y supervivencia: estadística de población, por país y década (modelada; consultas_perfil.py). Solo
 * reciben país, año, sexo y edades: nada de una persona ni de una familia. No hay datos (null) sin la esperanza al nacer
 * y la mortalidad de 0 a 5 años de la década. `crear(tablas, esperanza)` usa los períodos de esperanza.js.
 */
(function (M) {
  'use strict';

  var B = M.base, lanzar = B.lanzar, porOmision = B.porOmision;
  var supervivenciaEn = M.modelo.supervivenciaEn, edadDeSupervivencia = M.modelo.edadDeSupervivencia;

  function crear(tablas, esperanza) {
    var modeloLc = null;
    var perfiles = {};

    function perfilDe(codigo, anio, sexo) {
      B.comprobarSexo(sexo);
      var alNacer = M.esperanza.periodoQueContiene(esperanza.periodos(codigo + '|' + sexo + '|0'), anio);
      if (alNacer === null) return null;
      var desde = alNacer[0], e0 = alNacer[2];
      var clave = codigo + '|' + sexo + '|' + desde;
      if (!(clave in perfiles)) {
        var l5 = null, cinco = esperanza.periodos(codigo + '|T|5');
        for (var j = 0; j < cinco.length; j++) { if (cinco[j][0] === desde) { l5 = cinco[j][3]; break; } }
        if (modeloLc === null) modeloLc = M.modelo.crear(tablas.modelo_logcuadratico);
        perfiles[clave] = l5 === null ? null : modeloLc.perfil((1 - l5) * 1000, e0, sexo);
      }
      return perfiles[clave];
    }

    // [perfil, supervivencia a desdeEdad] de esa década, o null si no hay datos o nadie llegaba vivo a esa edad.
    function perfilDesde(codigo, anio, desdeEdad, sexo) {
      var perfil = perfilDe(codigo, anio, porOmision(sexo, 'T'));
      if (perfil === null) return null;
      var base = supervivenciaEn(perfil[0], desdeEdad);
      return base > 0 ? [perfil, base] : null;
    }

    function probabilidadDeLlegarA(codigo, anio, edad, sexo) {
      var perfil = perfilDe(codigo, anio, porOmision(sexo, 'T'));
      return perfil === null ? null : supervivenciaEn(perfil[0], edad);
    }

    function supervivientesEsperados(codigo, anio, nacidos, edad, sexo) {
      if (nacidos < 0) lanzar('nacidos no puede ser negativo: ' + nacidos);
      var p = probabilidadDeLlegarA(codigo, anio, edad, sexo);
      return p === null ? null : nacidos * p;
    }

    function fraccionDeMuertesAntesDe(codigo, anio, edad, desdeEdad, sexo) {
      desdeEdad = porOmision(desdeEdad, 0);
      if (edad < desdeEdad) lanzar('edad (' + edad + ') menor que desdeEdad (' + desdeEdad + ')');
      var encontrado = perfilDesde(codigo, anio, desdeEdad, sexo);
      if (encontrado === null) return null;
      return 1 - supervivenciaEn(encontrado[0][0], edad) / encontrado[1];
    }

    function edadDeMuertePercentil(codigo, anio, p, desdeEdad, sexo) {
      desdeEdad = porOmision(desdeEdad, 0);
      if (!(p > 0 && p < 1)) lanzar('p fuera de (0, 1): ' + p);
      var encontrado = perfilDesde(codigo, anio, desdeEdad, sexo);
      if (encontrado === null) return null;
      return edadDeSupervivencia(encontrado[0][0], encontrado[1] * (1 - p));
    }

    function edadesDeMuerteComunes(codigo, anio, desdeEdad, sexo) {
      var resultado = {};
      var porcentajes = [10, 25, 50, 75, 90];
      for (var i = 0; i < porcentajes.length; i++) {
        var edad = edadDeMuertePercentil(codigo, anio, porcentajes[i] / 100, desdeEdad, sexo);
        if (edad === null) return null;
        resultado['p' + porcentajes[i]] = edad;
      }
      return resultado;
    }

    return {
      probabilidadDeLlegarA: probabilidadDeLlegarA, supervivientesEsperados: supervivientesEsperados,
      fraccionDeMuertesAntesDe: fraccionDeMuertesAntesDe, edadDeMuertePercentil: edadDeMuertePercentil,
      edadesDeMuerteComunes: edadesDeMuerteComunes,
    };
  }

  M.perfiles = { crear: crear };
})(typeof module === 'object' && module.exports ? require('./registro.js') : (globalThis.MortalidadModulos = globalThis.MortalidadModulos || {}));
