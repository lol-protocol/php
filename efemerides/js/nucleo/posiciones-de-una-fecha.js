/*
 * Las posiciones de una fecha de calendario (no de un día juliano): valida la fecha y las opciones, la pasa a día juliano y
 * calcula el instante exacto, si hay hora, o el día entero, si no.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(
      require('./constantes.js'), require('./validacion.js'), require('./calendario.js'),
      require('./estilo-antiguo.js'), require('./posiciones.js')
    );
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    var n = raiz.EfemeridesNucleo;
    n.posicionesDeUnaFecha = fabrica(n.constantes, n.validacion, n.calendario, n.estiloAntiguo, n.posiciones);
  }
}(typeof self !== 'undefined' ? self : this, function (C, V, Cal, EstiloAntiguo, P) {
  'use strict';

  /** Valida y completa las opciones: { sistema, zona, hora, anioDesdeMarzo } con sus valores por omisión (la hora, sin mirar). */
  function leerOpciones(opciones) {
    var o = opciones || {};
    var sistema = o.sistema === undefined ? 'tropical' : o.sistema;
    V.comprobarSistema(sistema);
    var zona = o.zona === undefined ? 0 : o.zona;
    V.comprobarEnRango(zona, -14, 14, 'zona debe estar entre -14 y 14 horas');
    if (o.anioDesdeMarzo !== undefined && typeof o.anioDesdeMarzo !== 'boolean') throw new TypeError('anioDesdeMarzo debe ser verdadero o falso');
    return { sistema: sistema, zona: zona, hora: o.hora === undefined ? null : o.hora, anioDesdeMarzo: !!o.anioDesdeMarzo };
  }

  /** Lanza si la hora local dada no está entre 0 (incluida) y 24 (excluida). Sin hora (null), no hay nada que mirar. */
  function comprobarHora(hora) {
    if (hora !== null && (typeof hora !== 'number' || !isFinite(hora) || hora < 0 || hora >= 24)) {
      throw new RangeError('hora debe estar entre 0 (incluida) y 24');
    }
  }

  /** El año con que se calcula: el escrito, o el siguiente si es de «estilo antiguo» (solo con el calendario juliano). */
  function anioDeCalculo(anio, mes, dia, calendario, anioDesdeMarzo) {
    if (!anioDesdeMarzo) return anio;
    V.comprobarCalendario(calendario);
    if (calendario !== 'juliano') throw new RangeError("anioDesdeMarzo solo vale con el calendario 'juliano'");
    return EstiloAntiguo.anioDeEstiloAntiguo(anio, mes, dia);
  }

  /**
   * Las posiciones de una fecha. Con `hora` (0 a 24, hora local) y `zona` (horas de diferencia con UT: -5 para
   * Colombia), son las de ese instante. Sin hora, lo único honesto es el día entero: la Luna recorre unos 13°
   * al día y puede cambiar de signo, así que se devuelve la posición al mediodía local y los signos posibles
   * (`signos`, uno solo si no cambia ese día; se miran cada hora). `zona` es 0 si no se da.
   *
   * `anioDesdeMarzo: true` dice que el año de la fecha se escribió con el año empezando el 25 de marzo («estilo
   * antiguo»): de enero al 24 de marzo se calcula para el año siguiente. Solo vale con el calendario juliano. La
   * fecha con que se calculó queda en `fecha_calculada`.
   */
  function posicionesDeUnaFecha(anio, mes, dia, calendario, opciones) {
    var o = leerOpciones(opciones);
    var anioCalculo = anioDeCalculo(anio, mes, dia, calendario, o.anioDesdeMarzo);
    var jdMedianoche = Cal.validarFecha(anioCalculo, mes, dia, calendario) - o.zona / 24;
    var fechaCalculada = { anio: anioCalculo, mes: mes, dia: dia, calendario: calendario };
    comprobarHora(o.hora);
    if (o.hora !== null) {
      var exacta = P.posiciones(jdMedianoche + o.hora / 24, o.sistema);
      exacta.preciso = true;
      exacta.signos = {};
      C.CUERPOS.forEach(function (cuerpo) { exacta.signos[cuerpo] = [exacta.cuerpos[cuerpo].signo]; });
      exacta.fecha_calculada = fechaCalculada;
      return exacta;
    }
    var alMediodia = P.posiciones(jdMedianoche + 0.5, o.sistema);
    alMediodia.preciso = false;
    alMediodia.signos = P.signosDelDia(jdMedianoche, o.sistema);
    alMediodia.fecha_calculada = fechaCalculada;
    return alMediodia;
  }

  return { posicionesDeUnaFecha: posicionesDeUnaFecha };
}));
