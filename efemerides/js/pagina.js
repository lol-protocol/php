/*
 * La lógica de index.html sin tocar el DOM: leer lo que escribió la persona, validarlo, calcular y devolver el texto
 * listo para mostrar. La página solo pinta lo que sale de aquí (js/interfaz.js); así se prueba en Node, sin navegador.
 *
 * Los valores llegan como los entregan los campos del formulario (texto): { anio, mes, dia, era, calendario, hora,
 * zona, sistema, estiloAntiguo }. Nada sale de la máquina y nada se guarda.
 *
 * Este archivo es la fachada de js/pagina/: textos, formato, leer-fecha, avisos-de-calendario y calcular.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica({
      textos: require('./pagina/textos.js'),
      formato: require('./pagina/formato.js'),
      leerFecha: require('./pagina/leer-fecha.js'),
      avisosDeCalendario: require('./pagina/avisos-de-calendario.js'),
      calcular: require('./pagina/calcular.js')
    });
  } else {
    raiz.EfemeridesPagina = fabrica(raiz.EfemeridesPaginaModulos);
  }
}(typeof self !== 'undefined' ? self : this, function (modulos) {
  'use strict';

  return {
    MESES: modulos.textos.MESES,
    ULTIMO_ANIO_ANTIGUO: modulos.avisosDeCalendario.ULTIMO_ANIO_ANTIGUO,
    leerFecha: modulos.leerFecha.leerFecha,
    estiloAntiguoDisponible: modulos.avisosDeCalendario.estiloAntiguoDisponible,
    notaDelCalendario: modulos.avisosDeCalendario.notaDelCalendario,
    ILEGIBLE: modulos.calcular.ILEGIBLE,
    calcular: modulos.calcular.calcular,
    fechaTexto: modulos.formato.fechaTexto,
    grados: modulos.formato.grados,
    gradosHasta: modulos.formato.gradosHasta
  };
}));
