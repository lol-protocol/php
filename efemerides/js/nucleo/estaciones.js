/* Los solsticios y equinoccios de un año: cuando la longitud del Sol pasa por 0°, 90°, 180° y 270°. */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./matematicas.js'), require('./validacion.js'), require('./calendario.js'), require('./posiciones.js'), require('./zodiaco.js'), require('./busqueda.js'));
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    var n = raiz.EfemeridesNucleo;
    n.estaciones = fabrica(n.matematicas, n.validacion, n.calendario, n.posiciones, n.zodiaco, n.busqueda);
  }
}(typeof self !== 'undefined' ? self : this, function (M, V, Cal, P, Z, B) {
  'use strict';

  /** Lo que avanza el Sol, en grados por día: de media y en su momento más lento. */
  var GRADOS_POR_DIA = 0.98565;
  var GRADOS_POR_DIA_MINIMO = 0.95;
  /** Por la longitud del Sol: 0°, 90°, 180° y 270°. Sin «primavera» ni «invierno», que dependen del hemisferio. */
  var ESTACIONES = ['equinoccio_marzo', 'solsticio_junio', 'equinoccio_septiembre', 'solsticio_diciembre'];

  function longitudDelSol(jd) { return P.longitudes(jd).sol; }

  /**
   * Los solsticios y equinoccios de un año (astronómico) de un calendario, en orden: una lista de { id, jd, margen_horas }. El año
   * empieza el 1 de enero, en la hora local que dice `zona`. Casi siempre son cuatro; en el juliano, que se atrasa respecto al
   * Sol, un solsticio puede pasar de diciembre a enero, y ese año salen tres o cinco.
   */
  function estacionesDelAnio(anio, calendario, zona) {
    var zonaElegida = zona === undefined ? 0 : zona;
    V.comprobarEnRango(zonaElegida, -14, 14, 'zona debe estar entre -14 y 14 horas');
    var inicio = Cal.validarFecha(anio, 1, 1, calendario) - zonaElegida / 24;
    var fin = Cal.diaJuliano(anio + 1, 1, 1, calendario) - zonaElegida / 24;
    var estaciones = [];
    var cuarto = Math.floor(longitudDelSol(inicio) / 90) + 1;
    var jd = inicio;
    for (;;) {
      var objetivo = (cuarto % 4) * 90;
      var aproximado = jd + M.normalizarGrados(objetivo - longitudDelSol(jd)) / GRADOS_POR_DIA;
      jd = B.instanteDelAngulo(longitudDelSol, objetivo, aproximado, GRADOS_POR_DIA);
      if (jd === null || jd >= fin) return estaciones;
      estaciones.push({ id: ESTACIONES[cuarto % 4], jd: jd, margen_horas: Z.incertidumbre('sol', jd) / GRADOS_POR_DIA_MINIMO * 24 });
      cuarto++;
    }
  }

  return { ESTACIONES: ESTACIONES, estacionesDelAnio: estacionesDelAnio };
}));
