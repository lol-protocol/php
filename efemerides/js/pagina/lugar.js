/* El lugar que escribe la persona (opcional) y la salida y la puesta del Sol allí. El lugar no se guarda ni se envía. */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('../efemerides.js'), require('./formato.js'));
  } else {
    raiz.EfemeridesPaginaModulos = raiz.EfemeridesPaginaModulos || {};
    raiz.EfemeridesPaginaModulos.lugar = fabrica(raiz.Efemerides, raiz.EfemeridesPaginaModulos.formato);
  }
}(typeof self !== 'undefined' ? self : this, function (E, F) {
  'use strict';

  /** Cuántas horas puede separarse el huso del que toca por la longitud antes de avisar (los husos reales se apartan hasta unas 3). */
  var DESFASE_CORRIENTE = 3.5;

  function leerCoordenada(texto, tope, mensaje) {
    var numero = F.numero(texto);
    if (!(numero >= -tope && numero <= tope)) throw new RangeError(mensaje);
    return numero;
  }

  /** { latitud, longitud }, o null si no se escribió ninguna. Lanza RangeError, con un mensaje para mostrar, si falta una o no vale. */
  function leerLugar(valores) {
    var faltan = [valores.latitud, valores.longitud].map(F.estaVacio);
    if (faltan[0] && faltan[1]) return null;
    if (faltan[0] || faltan[1]) throw new RangeError('Para la salida y la puesta del Sol hacen falta la latitud y la longitud. Escribe las dos o deja las dos vacías.');
    return {
      latitud: leerCoordenada(valores.latitud, 90, 'Escribe la latitud como un número de -90 a 90 (negativa en el sur).'),
      longitud: leerCoordenada(valores.longitud, 180, 'Escribe la longitud como un número de -180 a 180 (negativa en el oeste).')
    };
  }

  /** «6:05»: la hora local, al minuto, de un instante del día que empieza en `jdMedianoche`. */
  function horaDelDia(jd, jdMedianoche) {
    var minutos = Math.min(1439, Math.round((jd - jdMedianoche) * 1440));
    return Math.floor(minutos / 60) + ':' + ('0' + minutos % 60).slice(-2);
  }

  function sucesosDelSol(sol, jdMedianoche) {
    if (sol.estado === 'dia_polar') return 'Ese día el Sol no se pone.';
    if (sol.estado === 'noche_polar') return 'Ese día el Sol no sale.';
    var salida = sol.salida === null ? 'no sale' : 'sale a las ' + horaDelDia(sol.salida, jdMedianoche);
    var puesta = sol.puesta === null ? 'no se pone' : 'se pone a las ' + horaDelDia(sol.puesta, jdMedianoche);
    return 'Ese día el Sol ' + salida + ' y ' + puesta + '.';
  }

  function avisoDeZona(zona, longitud) {
    var desfase = Math.abs(zona - longitud / 15);
    if (Math.min(desfase, 24 - desfase) <= DESFASE_CORRIENTE) return '';
    return ' Ojo: la diferencia con UT que escribiste (' + F.conSigno(zona) + ' h) no parece la de esa longitud, y las horas salen con ella.';
  }

  /** La frase sobre el Sol en ese lugar, para la fecha calculada; cadena vacía si no hay lugar. */
  function textoDelSol(lugar, fecha, zona) {
    if (lugar === null) return '';
    var jdMedianoche = E.diaJuliano(fecha.anio, fecha.mes, fecha.dia, fecha.calendario) - zona / 24;
    var sol = E.salidaYPuesta(jdMedianoche, lugar.latitud, lugar.longitud);
    return sucesosDelSol(sol, jdMedianoche) + avisoDeZona(zona, lugar.longitud);
  }

  return { leerLugar: leerLugar, textoDelSol: textoDelSol };
}));
