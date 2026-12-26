/*
 * Los eclipses de Sol y de Luna cercanos a un instante, con el método de Meeus (Astronomical Algorithms, cap. 54): para cada
 * luna nueva o llena media se corrige su instante y se calcula gamma (lo cerca que pasa el eje de la sombra) y u (el radio de
 * la sombra). Solo dice que hubo un eclipse en algún lugar del mundo, no desde dónde se vio.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./constantes.js'), require('./matematicas.js'), require('./calendario.js'), require('./tiempo.js'));
  } else {
    raiz.EfemeridesNucleo = raiz.EfemeridesNucleo || {};
    var n = raiz.EfemeridesNucleo;
    n.eclipses = fabrica(n.constantes, n.matematicas, n.calendario, n.tiempo);
  }
}(typeof self !== 'undefined' ? self : this, function (C, M, Cal, T) {
  'use strict';

  var LUNA_NUEVA_CERO = 2451550.09766;   // la luna nueva media de enero de 2000 (TT)
  var MES_SINODICO = 29.530588861;
  var LUNACIONES_A_MIRAR = 24;            // siempre hay al menos dos de Sol y dos de Luna (con penumbrales) al año

  function sen(grados) { return Math.sin(M.normalizarGrados(grados) * C.RADIANES_POR_GRADO); }
  function cos(grados) { return Math.cos(M.normalizarGrados(grados) * C.RADIANES_POR_GRADO); }

  /** Los argumentos de la lunación k (entera: luna nueva; con medio: llena). */
  function argumentos(k) {
    var t = k / 1236.85;
    var F = 160.7108 + 390.67050284 * k - 0.0016118 * t * t - 0.00000227 * t * t * t + 0.000000011 * t * t * t * t;
    var omega = 124.7746 - 1.56375588 * k + 0.0020672 * t * t + 0.00000215 * t * t * t;
    return {
      jdeMedio: LUNA_NUEVA_CERO + MES_SINODICO * k + 0.00015437 * t * t - 0.00000015 * t * t * t + 0.00000000073 * t * t * t * t,
      E: 1 - 0.002516 * t - 0.0000074 * t * t,
      M: 2.5534 + 29.1053567 * k - 0.0000014 * t * t - 0.00000011 * t * t * t,
      Mp: 201.5643 + 385.81693528 * k + 0.0107582 * t * t + 0.00001238 * t * t * t - 0.000000058 * t * t * t * t,
      F: F,
      F1: F - 0.02665 * sen(omega),
      A1: 299.77 + 0.107408 * k - 0.009173 * t * t,
      omega: omega
    };
  }

  /** El instante del máximo (día juliano en TT). */
  function maximo(a, esDeSol) {
    var E = a.E, m = a.M, mp = a.Mp, f1 = a.F1;
    return a.jdeMedio +
      (esDeSol ? -0.4075 : -0.4065) * sen(mp) + (esDeSol ? 0.1721 : 0.1727) * E * sen(m) +
      0.0161 * sen(2 * mp) - 0.0097 * sen(2 * f1) + 0.0073 * E * sen(mp - m) - 0.005 * E * sen(mp + m) -
      0.0023 * sen(mp - 2 * f1) + 0.0021 * E * sen(2 * m) + 0.0012 * sen(mp + 2 * f1) + 0.0006 * E * sen(2 * mp + m) -
      0.0004 * sen(3 * mp) - 0.0003 * E * sen(m + 2 * f1) + 0.0003 * sen(a.A1) - 0.0002 * E * sen(m - 2 * f1) -
      0.0002 * E * sen(2 * mp - m) - 0.0002 * sen(a.omega);
  }

  function gammaYSombra(a) {
    var E = a.E, m = a.M, mp = a.Mp, f1 = a.F1;
    var P = 0.207 * E * sen(m) + 0.0024 * E * sen(2 * m) - 0.0392 * sen(mp) + 0.0116 * sen(2 * mp) -
      0.0073 * E * sen(mp + m) + 0.0067 * E * sen(mp - m) + 0.0118 * sen(2 * f1);
    var Q = 5.2207 - 0.0048 * E * cos(m) + 0.002 * E * cos(2 * m) - 0.3299 * cos(mp) - 0.006 * E * cos(mp + m) +
      0.0041 * E * cos(mp - m);
    return {
      gamma: (P * cos(f1) + Q * sen(f1)) * (1 - 0.0048 * Math.abs(cos(f1))),
      u: 0.0059 + 0.0046 * E * cos(m) - 0.0182 * cos(mp) + 0.0004 * cos(2 * mp) - 0.0005 * cos(m + mp)
    };
  }

  /** La clase de un eclipse de Sol y, si es parcial, la parte del diámetro del Sol que se tapa donde más. */
  function claseDeSol(gamma, u) {
    var g = Math.abs(gamma);
    if (g > 1.5433 + u) return null;
    if (g > 0.9972) {
      // Fuera del centro: la sombra o su prolongación aún puede rozar un polo.
      if (g < 0.9972 + Math.abs(u)) return { clase: u < 0 ? 'total' : 'anular', magnitud: null };
      return { clase: 'parcial', magnitud: (1.5433 + u - g) / (0.5461 + 2 * u) };
    }
    if (u < 0) return { clase: 'total', magnitud: null };
    if (u > 0.0047) return { clase: 'anular', magnitud: null };
    return { clase: u < 0.00464 * Math.sqrt(1 - gamma * gamma) ? 'hibrido' : 'anular', magnitud: null };
  }

  /** La clase de un eclipse de Luna y su magnitud (umbral, o penumbral si no llega a la sombra). */
  function claseDeLuna(gamma, u) {
    var g = Math.abs(gamma);
    var umbral = (1.0128 - u - g) / 0.545;
    var penumbral = (1.5573 + u - g) / 0.545;
    if (umbral >= 1) return { clase: 'total', magnitud: umbral };
    if (umbral > 0) return { clase: 'parcial', magnitud: umbral };
    return penumbral > 0 ? { clase: 'penumbral', magnitud: penumbral } : null;
  }

  /** Cuántas horas puede fallar el instante en tiempo universal: el método y, lejos de hoy, sobre todo ΔT. */
  function margenEnHoras(jd) {
    var siglos = Math.abs(T.anioDecimal(jd) - 2000) / 100;
    return 0.1 + 0.001 * siglos * siglos;
  }

  /** El eclipse de la lunación k, o null si en ella no lo hubo. `astro` es 'sol' (k entera) o 'luna' (k con medio). */
  function eclipseDeLunacion(k, astro) {
    var a = argumentos(k);
    if (Math.abs(sen(a.F)) > 0.36) return null;
    var esDeSol = astro === 'sol';
    var sombra = gammaYSombra(a);
    var tipo = esDeSol ? claseDeSol(sombra.gamma, sombra.u) : claseDeLuna(sombra.gamma, sombra.u);
    if (!tipo) return null;
    var jdTT = maximo(a, esDeSol);
    var jd = jdTT - T.deltaT(jdTT) / 86400;
    return { astro: astro, clase: tipo.clase, jd: jd, jd_tt: jdTT, gamma: sombra.gamma, magnitud: tipo.magnitud, margen_horas: margenEnHoras(jd) };
  }

  /** El primer eclipse de ese astro desde la lunación `desde`, avanzando (paso 1) o retrocediendo (-1), al otro lado de `jd`. */
  function buscar(astro, desde, paso, jd) {
    for (var i = 0; i < LUNACIONES_A_MIRAR; i++) {
      var k = desde + i * paso;
      var e = eclipseDeLunacion(k, astro);
      if (e && (paso > 0 ? e.jd >= jd : e.jd < jd)) return e.jd >= Cal.JD_MINIMO && e.jd <= Cal.JD_MAXIMO ? e : null;
    }
    return null;
  }

  function cercanos(jd, astro) {
    var medio = astro === 'sol' ? 0 : 0.5;
    var k = Math.floor((jd - LUNA_NUEVA_CERO) / MES_SINODICO - medio) + medio;
    return { anterior: buscar(astro, k + 1, -1, jd), siguiente: buscar(astro, k - 1, 1, jd) };
  }

  /**
   * El eclipse de Sol y el de Luna anteriores y siguientes a un instante: { sol: { anterior, siguiente }, luna: {…} }. Cada uno
   * es { astro, clase, jd, jd_tt, gamma, magnitud, margen_horas }, o null si cae fuera del rango de las tablas.
   */
  function eclipsesCercanos(jdUT) {
    Cal.comprobarDiaJulianoEnRango(jdUT);
    return { sol: cercanos(jdUT, 'sol'), luna: cercanos(jdUT, 'luna') };
  }

  return { eclipsesCercanos: eclipsesCercanos, eclipseDeLunacion: eclipseDeLunacion };
}));
