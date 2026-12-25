/*
 * El movimiento de cada cuerpo en longitud: su velocidad y si va directo, retrocede (retrógrado) o está casi detenido. El
 * retroceso es aparente: es la Tierra, que adelanta al planeta o es adelantada por él.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./constantes.js'), require('./matematicas.js'), require('./calendario.js'), require('./tiempo.js'), require('./planetas.js'), require('./posiciones.js'));
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    var n = raiz.EfemeridesNucleo;
    n.movimiento = fabrica(n.constantes, n.matematicas, n.calendario, n.tiempo, n.planetas, n.posiciones);
  }
}(typeof self !== 'undefined' ? self : this, function (C, M, Cal, T, Planetas, P) {
  'use strict';

  /** Medio paso, en días, con que se mide la velocidad. */
  var MEDIO_PASO = 0.5;
  /** Un astro que cambia de sentido a menos de estos días se da por «casi detenido»: el cálculo no fija el momento exacto. */
  var DIAS_CASI_DETENIDO = 1;

  function enRango(jd) { return jd >= Cal.JD_MINIMO && jd <= Cal.JD_MAXIMO; }

  /**
   * `otro` si se puede comparar con `jd`, o `jd` si no: fuera del rango no hay datos, y al pasar de una tabla del JPL a la otra
   * (1800 y 2050) la longitud da un salto que parecería un retroceso.
   */
  function vecinoComparable(jd, otro) {
    if (!enRango(otro)) return jd;
    var mismaTabla = Planetas.usaTabla1En(T.siglosDesdeJ2000(jd)) === Planetas.usaTabla1En(T.siglosDesdeJ2000(otro));
    return mismaTabla ? otro : jd;
  }

  /** La velocidad en longitud de cada cuerpo, en grados por día: negativa si retrocede. */
  function velocidades(jdUT) {
    var desde = vecinoComparable(jdUT, jdUT - MEDIO_PASO);
    var hasta = vecinoComparable(jdUT, jdUT + MEDIO_PASO);
    var antes = P.longitudes(desde), despues = P.longitudes(hasta);
    var resultado = {};
    C.CUERPOS.forEach(function (cuerpo) {
      resultado[cuerpo] = M.giroCorto(antes[cuerpo], despues[cuerpo]) / (hasta - desde);
    });
    return resultado;
  }

  /**
   * Hacia dónde se mueve cada cuerpo visto desde la Tierra: { velocidad, estado }. El estado es 'directo', 'retrogrado' (parece
   * retroceder) o 'estacionario' (cambia de sentido en un día o menos). El Sol y la Luna van siempre directos.
   */
  function movimientos(jdUT) {
    Cal.comprobarDiaJulianoEnRango(jdUT);
    var ahora = velocidades(jdUT);
    var antes = velocidades(Math.max(Cal.JD_MINIMO, jdUT - DIAS_CASI_DETENIDO));
    var despues = velocidades(Math.min(Cal.JD_MAXIMO, jdUT + DIAS_CASI_DETENIDO));
    var resultado = {};
    C.CUERPOS.forEach(function (cuerpo) {
      var cambia = (antes[cuerpo] < 0) !== (despues[cuerpo] < 0);
      resultado[cuerpo] = { velocidad: ahora[cuerpo], estado: cambia ? 'estacionario' : ahora[cuerpo] < 0 ? 'retrogrado' : 'directo' };
    });
    return resultado;
  }

  return { movimientos: movimientos };
}));
