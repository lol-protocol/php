/*
 * Las series de Londres (muertes por año, 1629-1902) y de Inglaterra y Gales (tasas, 1541-2015): consultas_londres.py.
 * `crear(tablas)` devuelve las consultas.
 */
(function (M) {
  'use strict';

  var T = M.tablas, porOmision = M.base.porOmision, excesoSobreVecinos = M.base.excesoSobreVecinos;

  function crear(tablas) {
    var londres = null;
    var inglaterra = null;

    function serieDeLondres() {
      if (londres === null) {
        londres = {};
        var t = tablas.londres_muertes;
        var c = T.columnasDe(t);
        t.filas.forEach(function (f) {
          londres[Number(f[c.anio])] = [Number(f[c.muertes_totales]), Number(f[c.muertes_viruela])];
        });
      }
      return londres;
    }

    function muertesLondres(anio) {
      var m = serieDeLondres()[anio];
      return m === undefined ? null : { totales: m[0], viruela: m[1] };
    }

    function excesoDeMuertesLondres(anio, ventana) {
      ventana = porOmision(ventana, 5);
      var serie = serieDeLondres();
      if (serie[anio] === undefined) return null;
      var vecinos = [];
      for (var a = anio - ventana; a <= anio + ventana; a++) {
        if (a !== anio && serie[a] !== undefined) vecinos.push(serie[a][0]);
      }
      return excesoSobreVecinos(serie[anio][0], vecinos);
    }

    function serieDeInglaterra() {
      if (inglaterra === null) {
        var t = tablas.inglaterra_tasas;
        var c = T.columnasDe(t);
        inglaterra = t.filas.map(function (f) {
          return [Number(f[c.anio]), Number(f[c.natalidad]), Number(f[c.mortalidad])];
        });
      }
      return inglaterra;
    }

    // La posición de `anio` en la serie de Inglaterra, o -1.
    function posicionDe(anio) {
      var serie = serieDeInglaterra();
      for (var i = 0; i < serie.length; i++) {
        if (serie[i][0] === anio) return i;
      }
      return -1;
    }

    function tasasInglaterra(anio) {
      var i = posicionDe(anio);
      return i < 0 ? null : { natalidad: serieDeInglaterra()[i][1], mortalidad: serieDeInglaterra()[i][2] };
    }

    function excesoDeMortalidadInglaterra(anio, vecinos) {
      vecinos = porOmision(vecinos, 2);
      var serie = serieDeInglaterra();
      var indice = posicionDe(anio);
      if (indice < 0) return null;
      var valores = [];
      for (var j = indice - vecinos; j <= indice + vecinos; j++) {
        if (j !== indice && j >= 0 && j < serie.length) valores.push(serie[j][2]);
      }
      return excesoSobreVecinos(serie[indice][2], valores);
    }

    function aniosDeMortalidadAnormalInglaterra(umbral) {
      umbral = porOmision(umbral, 1.15);
      var resultado = [];
      serieDeInglaterra().forEach(function (f) {
        var exceso = excesoDeMortalidadInglaterra(f[0]);
        if (exceso !== null && exceso >= umbral) resultado.push({ anio: f[0], exceso: exceso });
      });
      return resultado;
    }

    return {
      muertesLondres: muertesLondres, excesoDeMuertesLondres: excesoDeMuertesLondres,
      tasasInglaterra: tasasInglaterra, excesoDeMortalidadInglaterra: excesoDeMortalidadInglaterra,
      aniosDeMortalidadAnormalInglaterra: aniosDeMortalidadAnormalInglaterra,
    };
  }

  M.series = { crear: crear };
})(typeof module === 'object' && module.exports ? require('./registro.js') : (globalThis.MortalidadModulos = globalThis.MortalidadModulos || {}));
