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

  function textosDeLunas(jd, calendario, zona) {
    var lunas = E.lunasCercanas(jd);
    var candidatas = [
      ['Luna nueva anterior', lunas.nueva.anterior], ['Luna llena anterior', lunas.llena.anterior],
      ['Luna nueva siguiente', lunas.nueva.siguiente], ['Luna llena siguiente', lunas.llena.siguiente]
    ];
    return candidatas
      .filter(function (c) { return c[1] !== null; })
      .sort(function (a, b) { return a[1].jd - b[1].jd; })
      .map(function (c) { return c[0] + ': ' + cuando(c[1], calendario, zona) + '.'; });
  }

  function textosDeEclipses(jd, calendario, zona) {
    var eclipses = E.eclipsesCercanos(jd);
    var candidatos = [
      ['anterior', eclipses.sol.anterior], ['anterior', eclipses.luna.anterior],
      ['siguiente', eclipses.sol.siguiente], ['siguiente', eclipses.luna.siguiente]
    ];
    return candidatos
      .filter(function (c) { return c[1] !== null; })
      .sort(function (a, b) { return a[1].jd - b[1].jd; })
      .map(function (c) {
        var e = c[1];
        return 'Eclipse de ' + TEXTOS.ASTROS[e.astro] + ' ' + c[0] + ', ' + TEXTOS.ECLIPSES[e.astro][e.clase] + ': ' + cuando(e, calendario, zona) + '.';
      });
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
