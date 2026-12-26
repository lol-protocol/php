/* Redacta lo que rodea a la fecha: las lunas nuevas y llenas cercanas, los eclipses, los solsticios y equinoccios del año y los ángulos. */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('../efemerides.js'), require('./textos.js'), require('./formato.js'));
  } else {
    raiz.EfemeridesPaginaModulos = raiz.EfemeridesPaginaModulos || {};
    var m = raiz.EfemeridesPaginaModulos;
    m.cielo = fabrica(raiz.Efemerides, m.textos, m.formato);
  }
}(typeof self !== 'undefined' ? self : this, function (E, TEXTOS, F) {
  'use strict';

  /**
   * «27 de enero de 1987 d. C., hacia las 8 h (±1 h)», en el calendario y la zona de la persona. Se redondea a la hora entera, y
   * el margen suma ese redondeo al del cálculo.
   */
  function cuando(suceso, calendario, zona) {
    var fecha = E.fechaDeDiaJuliano(suceso.jd + (zona + 0.5) / 24, calendario);
    var dia = Math.floor(fecha.dia);
    var hora = Math.floor((fecha.dia - dia) * 24);
    return F.fechaTexto({ anio: fecha.anio, mes: fecha.mes, dia: dia }) + ', hacia las ' + hora + ' h (±' + Math.ceil(suceso.margen_horas + 0.5) + ' h)';
  }

  /** Las líneas de los sucesos [{ nombre, suceso }] que hay (null: fuera del rango), del más antiguo al más reciente. */
  function enOrden(sucesos, calendario, zona) {
    return sucesos
      .filter(function (s) { return s.suceso !== null; })
      .sort(function (a, b) { return a.suceso.jd - b.suceso.jd; })
      .map(function (s) { return s.nombre + ': ' + cuando(s.suceso, calendario, zona) + '.'; });
  }

  function textosDeLunas(jd, calendario, zona) {
    var lunas = E.lunasCercanas(jd);
    return enOrden([
      { nombre: 'Luna nueva anterior', suceso: lunas.nueva.anterior }, { nombre: 'Luna llena anterior', suceso: lunas.llena.anterior },
      { nombre: 'Luna nueva siguiente', suceso: lunas.nueva.siguiente }, { nombre: 'Luna llena siguiente', suceso: lunas.llena.siguiente }
    ], calendario, zona);
  }

  function textosDeEclipses(jd, calendario, zona) {
    var eclipses = E.eclipsesCercanos(jd);
    function eclipse(astro, lado) {
      var e = eclipses[astro][lado];
      return { nombre: e && 'Eclipse de ' + TEXTOS.ASTROS[astro] + ' ' + lado + ', ' + TEXTOS.ECLIPSES[astro][e.clase], suceso: e };
    }
    return enOrden([eclipse('sol', 'anterior'), eclipse('luna', 'anterior'), eclipse('sol', 'siguiente'), eclipse('luna', 'siguiente')], calendario, zona);
  }

  function textosDeEstaciones(anio, calendario, zona) {
    return E.estacionesDelAnio(anio, calendario, zona).map(function (s) {
      return TEXTOS.ESTACIONES[s.id] + ': ' + cuando(s, calendario, zona) + '.';
    });
  }

  function textosDeAngulos(jd) {
    return E.angulosEntreAstros(E.longitudes(jd)).map(function (a) {
      return TEXTOS.ASTROS[a.astros[0]] + ' y ' + TEXTOS.ASTROS[a.astros[1]] + ': ' + TEXTOS.ANGULOS[a.angulo] + ', a ' + F.grados(a.separacion) + '.';
    });
  }

  /** Las listas, ya redactadas, de un resultado de posicionesDeUnaFecha(). */
  function cieloDe(resultado, zona) {
    var fecha = resultado.fecha_calculada;
    return {
      lunas: textosDeLunas(resultado.jd, fecha.calendario, zona),
      eclipses: textosDeEclipses(resultado.jd, fecha.calendario, zona),
      tituloDeEstaciones: 'Solsticios y equinoccios del ' + F.anioTexto(fecha.anio) + ' (' + fecha.calendario + ')',
      estaciones: textosDeEstaciones(fecha.anio, fecha.calendario, zona),
      angulos: textosDeAngulos(resultado.jd),
      notaDeAngulos: resultado.preciso ? '' : 'Sin hora, los ángulos son los del mediodía; los de la Luna cambian en unas horas.'
    };
  }

  return { cieloDe: cieloDe };
}));
