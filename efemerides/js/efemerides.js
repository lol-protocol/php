/*
 * Efemérides aproximadas: dónde estaban el Sol, la Luna y los planetas en una fecha, con un error de
 * una fracción de grado. Todo se calcula aquí, en el navegador o en Node: la fecha no sale de la máquina
 * y no se guarda nada.
 *
 * Los planetas usan los elementos keplerianos aproximados del JPL (Standish y Williams): la Tabla 1 entre
 * 1800 y 2050 y la Tabla 2 (con sus términos extra) fuera de ese tramo, de 3000 a. C. a 3000 d. C. La Luna usa
 * los 32 términos mayores de la serie de Meeus. Los datos están en datos/modelo.json (js/datos.js es su copia
 * generada); aquí solo hay funciones puras.
 *
 * Es un cálculo astronómico, no una lectura astrológica: no dice nada del carácter de nadie.
 *
 * Años: se usa el año astronómico, el que tiene año 0 (1 a. C. = 0, 2 a. C. = -1). anioAstronomico() lo
 * convierte desde «a. C.».
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./datos.js'));
  } else {
    raiz.Efemerides = fabrica(raiz.EfemeridesDatos);
  }
}(typeof self !== 'undefined' ? self : this, function (MODELO) {
  'use strict';

  var RAD = Math.PI / 180;
  var J2000 = 2451545.0;
  var DIAS_POR_SIGLO = 36525;
  /** Rango admitido (año astronómico): lo que cubren las tablas del JPL. */
  var ANIO_MINIMO = -3000;
  var ANIO_MAXIMO = 3000;
  var CALENDARIOS = ['juliano', 'gregoriano'];
  var SISTEMAS = ['tropical', 'sideral'];
  var CUERPOS = MODELO.cuerpos.slice();
  var SIGNOS = MODELO.signos.slice();
  var FASES = MODELO.fases.slice();
  /** El día juliano de 1582-10-15 (gregoriano): el primer día de la reforma. */
  var JD_REFORMA = 2299160.5;

  function normalizar(grados) {
    var r = grados % 360;
    if (r < 0) r += 360;
    // Un negativo diminuto (-1e-15) suma 360 y se redondea a 360 exacto: fuera de [0, 360) y con «30°» de grado.
    return r >= 360 ? 0 : r;
  }

  function polinomio(c, t) {
    var r = 0;
    for (var i = c.length - 1; i >= 0; i--) r = r * t + c[i];
    return r;
  }

  function comprobarCalendario(calendario) {
    if (CALENDARIOS.indexOf(calendario) === -1) {
      throw new RangeError("calendario debe ser 'juliano' o 'gregoriano', no '" + calendario + "'");
    }
  }

  function comprobarSistema(sistema) {
    if (SISTEMAS.indexOf(sistema) === -1) {
      throw new RangeError("sistema debe ser 'tropical' o 'sideral', no '" + sistema + "'");
    }
  }

  function comprobarNumero(valor, nombre) {
    if (typeof valor !== 'number' || !isFinite(valor)) throw new TypeError(nombre + ' debe ser un número finito');
  }

  function comprobarEntero(valor, nombre) {
    if (typeof valor !== 'number' || !isFinite(valor) || Math.floor(valor) !== valor) {
      throw new TypeError(nombre + ' debe ser un entero');
    }
  }

  /** Año astronómico desde un año «a. C.» o «d. C.»: 1 a. C. es el año 0. */
  function anioAstronomico(anio, era) {
    comprobarEntero(anio, 'anio');
    if (anio < 1) throw new RangeError('anio debe ser 1 o más (la era se indica aparte)');
    if (era === 'dC') return anio;
    if (era === 'aC') return 1 - anio;
    throw new RangeError("era debe ser 'aC' o 'dC', no '" + era + "'");
  }

  /** El día juliano (a las 0 h UT del día dado; con decimales en el día, la hora) de una fecha de un calendario. */
  function diaJuliano(anio, mes, dia, calendario) {
    comprobarCalendario(calendario);
    comprobarEntero(anio, 'anio');
    comprobarEntero(mes, 'mes');
    if (mes < 1 || mes > 12) throw new RangeError('mes debe estar entre 1 y 12, no ' + mes);
    comprobarNumero(dia, 'dia');
    var a = anio;
    var m = mes;
    if (m <= 2) { a -= 1; m += 12; }
    var b = 0;
    if (calendario === 'gregoriano') {
      var s = Math.floor(a / 100);
      b = 2 - s + Math.floor(s / 4);
    }
    return Math.floor(365.25 * (a + 4716)) + Math.floor(30.6001 * (m + 1)) + dia + b - 1524.5;
  }

  /** La fecha de un día juliano en un calendario: {anio, mes, dia} con el día fraccionario. */
  function fechaDeDiaJuliano(jd, calendario) {
    comprobarCalendario(calendario);
    comprobarNumero(jd, 'jd');
    var z = Math.floor(jd + 0.5);
    var f = jd + 0.5 - z;
    var a = z;
    if (calendario === 'gregoriano') {
      var alfa = Math.floor((z - 1867216.25) / 36524.25);
      a = z + 1 + alfa - Math.floor(alfa / 4);
    }
    var b = a + 1524;
    var c = Math.floor((b - 122.1) / 365.25);
    var d = Math.floor(365.25 * c);
    var e = Math.floor((b - d) / 30.6001);
    var dia = b - d - Math.floor(30.6001 * e) + f;
    var mes = e < 14 ? e - 1 : e - 13;
    return { anio: mes > 2 ? c - 4716 : c - 4715, mes: mes, dia: dia };
  }

  /**
   * Comprueba que la fecha existe en ese calendario (el 29 de febrero de 1900 existe en el juliano y no en el
   * gregoriano; el 31 de abril no existe en ninguno) y que cae en el rango que cubren las tablas. Devuelve el
   * día juliano de sus 0 h, o lanza RangeError / TypeError.
   */
  function validarFecha(anio, mes, dia, calendario) {
    comprobarCalendario(calendario);
    comprobarEntero(anio, 'anio');
    comprobarEntero(mes, 'mes');
    comprobarEntero(dia, 'dia');
    if (anio < ANIO_MINIMO || anio > ANIO_MAXIMO) {
      throw new RangeError('anio debe estar entre ' + ANIO_MINIMO + ' y ' + ANIO_MAXIMO + ' (año astronómico), no ' + anio);
    }
    if (mes < 1 || mes > 12) throw new RangeError('mes debe estar entre 1 y 12, no ' + mes);
    if (dia < 1 || dia > 31) throw new RangeError('dia debe estar entre 1 y 31, no ' + dia);
    var jd = diaJuliano(anio, mes, dia, calendario);
    var vuelta = fechaDeDiaJuliano(jd, calendario);
    if (vuelta.anio !== anio || vuelta.mes !== mes || vuelta.dia !== dia) {
      throw new RangeError('el ' + dia + '/' + mes + '/' + anio + ' no existe en el calendario ' + calendario);
    }
    return jd;
  }

  /** La misma fecha en el otro calendario (o en el mismo: la devuelve igual). */
  function convertirFecha(anio, mes, dia, desde, hacia) {
    var jd = validarFecha(anio, mes, dia, desde);
    var f = fechaDeDiaJuliano(jd, hacia);
    return { anio: f.anio, mes: f.mes, dia: Math.round(f.dia) };
  }

  /** Año con decimales de un día juliano (para ΔT y la ayanamsa). */
  function anioDecimal(jd) {
    return 2000 + (jd - J2000) / 365.25;
  }

  /**
   * ΔT = TT − UT en segundos: la parábola de largo plazo de Morrison y Stephenson. Sirve para fechas antiguas, donde
   * el error es de minutos; hoy se equivoca en un minuto o dos, que a la Luna le cuesta menos de 0,02°.
   */
  function deltaT(jd) {
    comprobarNumero(jd, 'jd');
    var t = (anioDecimal(jd) - 1820) / 100;
    return -20 + 32 * t * t;
  }

  function ecuacionDeKepler(mGrados, e) {
    var m = mGrados * RAD;
    var u = m + e * Math.sin(m);
    for (var i = 0; i < 50; i++) {
      var d = (m - (u - e * Math.sin(u))) / (1 - e * Math.cos(u));
      u += d;
      if (Math.abs(d) < 1e-12) break;
    }
    return u;
  }

  /** Posición heliocéntrica (x, y, z) de un cuerpo en la eclíptica media de J2000, en ua. */
  function vectorHeliocentrico(nombre, t) {
    var usaTabla1 = t >= MODELO.tabla1.desde_T && t <= MODELO.tabla1.hasta_T;
    var el = (usaTabla1 ? MODELO.tabla1.elementos : MODELO.tabla2.elementos)[nombre];
    var v = {};
    MODELO.orden_elementos.forEach(function (k) { v[k] = el[k][0] + el[k][1] * t; });
    var omega = v.varpi - v.Omega;
    var anomalia = v.L - v.varpi;
    var extra = usaTabla1 ? null : MODELO.tabla2.terminos_m[nombre];
    if (extra) {
      anomalia += extra.b * t * t + extra.c * Math.cos(extra.f * t * RAD) + extra.s * Math.sin(extra.f * t * RAD);
    }
    anomalia = ((anomalia + 180) % 360 + 360) % 360 - 180;
    var u = ecuacionDeKepler(anomalia, v.e);
    var xp = v.a * (Math.cos(u) - v.e);
    var yp = v.a * Math.sqrt(1 - v.e * v.e) * Math.sin(u);
    var cw = Math.cos(omega * RAD), sw = Math.sin(omega * RAD);
    var cO = Math.cos(v.Omega * RAD), sO = Math.sin(v.Omega * RAD);
    var ci = Math.cos(v.I * RAD), si = Math.sin(v.I * RAD);
    return {
      x: (cw * cO - sw * sO * ci) * xp + (-sw * cO - cw * sO * ci) * yp,
      y: (cw * sO + sw * cO * ci) * xp + (-sw * sO + cw * cO * ci) * yp,
      z: (sw * si) * xp + (cw * si) * yp
    };
  }

  /** Precesión general en longitud desde J2000, en grados. */
  function precesion(t) {
    return (MODELO.precesion_segundos[0] * t + MODELO.precesion_segundos[1] * t * t) / 3600;
  }

  /** Longitud eclíptica tropical de la Luna (equinoccio de la fecha) para t siglos TT desde J2000. */
  function longitudLuna(t) {
    var L = MODELO.luna;
    var media = polinomio(L.media, t);
    var d = polinomio(L.d, t) * RAD;
    var m = polinomio(L.m, t) * RAD;
    var mp = polinomio(L.mp, t) * RAD;
    var f = polinomio(L.f, t) * RAD;
    var e = polinomio(L.excentricidad, t);
    var suma = 0;
    MODELO.terminos_lunares.forEach(function (x) {
      suma += x[4] * Math.pow(e, Math.abs(x[1])) * Math.sin(x[0] * d + x[1] * m + x[2] * mp + x[3] * f);
    });
    suma += L.aditivos[0] * Math.sin((L.a1[0] + L.a1[1] * t) * RAD)
      + L.aditivos[1] * Math.sin(media * RAD - f)
      + L.aditivos[2] * Math.sin((L.a2[0] + L.a2[1] * t) * RAD);
    return normalizar(media + suma / 1e6);
  }

  /** Distancia entre el equinoccio tropical y el origen sideral (ayanamsa de Lahiri), en grados. */
  function ayanamsa(jd) {
    comprobarNumero(jd, 'jd');
    return MODELO.ayanamsa_lahiri.j2000 + (jd - J2000) / 365.25 * MODELO.ayanamsa_lahiri.por_anio_segundos / 3600;
  }

  /**
   * Los límites del cálculo en día juliano. Cubren el primer día de ANIO_MINIMO y el último de ANIO_MAXIMO en los dos
   * calendarios (que ahí se llevan decenas de días), y dos o tres días más para la hora y el huso (hasta 14 h).
   */
  var JD_MINIMO = Math.min(diaJuliano(ANIO_MINIMO, 1, 1, 'juliano'), diaJuliano(ANIO_MINIMO, 1, 1, 'gregoriano')) - 2;
  var JD_MAXIMO = Math.max(diaJuliano(ANIO_MAXIMO, 12, 31, 'juliano'), diaJuliano(ANIO_MAXIMO, 12, 31, 'gregoriano')) + 3;

  function comprobarDiaJuliano(jd) {
    if (typeof jd !== 'number' || !isFinite(jd)) throw new TypeError('jd debe ser un número');
    if (jd < JD_MINIMO || jd > JD_MAXIMO) {
      throw new RangeError('la fecha debe estar entre los años ' + ANIO_MINIMO + ' y ' + ANIO_MAXIMO);
    }
  }

  /**
   * Las longitudes eclípticas tropicales (0 a 360°) del Sol, la Luna y los siete planetas en un día juliano en
   * tiempo universal. Son geocéntricas y aparentes, salvo la nutación y la aberración (menos de 0,01°).
   */
  function longitudes(jdUT) {
    comprobarDiaJuliano(jdUT);
    var t = (jdUT + deltaT(jdUT) / 86400 - J2000) / DIAS_POR_SIGLO;
    var p = precesion(t);
    var tierra = vectorHeliocentrico('tierra_luna', t);
    function geocentrica(v) {
      return normalizar(Math.atan2(v.y - tierra.y, v.x - tierra.x) / RAD + p);
    }
    var r = { sol: normalizar(Math.atan2(-tierra.y, -tierra.x) / RAD + p), luna: longitudLuna(t) };
    ['mercurio', 'venus', 'marte', 'jupiter', 'saturno', 'urano', 'neptuno'].forEach(function (c) {
      r[c] = geocentrica(vectorHeliocentrico(c, t));
    });
    return r;
  }

  /**
   * El signo de una longitud tropical, o sideral (Lahiri) si se pide: {signo, indice, grado}. Con el zodiaco sideral
   * hace falta `jdUT`: la ayanamsa crece unos 50″ al año y sin la fecha el resultado sería un signo equivocado.
   */
  function signoDeLongitud(longitud, sistema, jdUT) {
    var s = sistema === undefined ? 'tropical' : sistema;
    comprobarSistema(s);
    if (typeof longitud !== 'number' || !isFinite(longitud)) throw new TypeError('longitud debe ser un número');
    if (s === 'sideral' && (typeof jdUT !== 'number' || !isFinite(jdUT))) {
      throw new TypeError('con el zodiaco sideral hace falta jdUT, el día juliano: la ayanamsa cambia con los años');
    }
    var l = normalizar(longitud - (s === 'sideral' ? ayanamsa(jdUT) : 0));
    var indice = Math.min(11, Math.floor(l / 30));
    return { signo: SIGNOS[indice], indice: indice, grado: l - indice * 30 };
  }

  /**
   * La incertidumbre declarada, en grados, de la longitud de un cuerpo en un día juliano: el error máximo medido contra
   * JPL Horizons en ese tramo de años, con holgura (ver «incertidumbre_grados» en datos/modelo.json).
   */
  function incertidumbre(cuerpo, jd) {
    var tabla = MODELO.incertidumbre_grados;
    var lista = tabla.por_cuerpo[cuerpo];
    if (!lista) throw new RangeError("cuerpo desconocido: '" + cuerpo + "'");
    comprobarNumero(jd, 'jd');
    var anio = anioDecimal(jd);
    var lim = tabla.tramos_hasta_anio;
    return lista[anio < lim[0] ? 0 : anio < lim[1] ? 1 : anio < lim[2] ? 2 : 3];
  }

  /**
   * Qué tan cerca está una longitud (ya en el zodiaco que se use) del límite de su signo: los grados que le faltan
   * al límite más cercano y el signo que hay al otro lado.
   */
  function margenDeSigno(longitud) {
    comprobarNumero(longitud, 'longitud');
    var l = normalizar(longitud);
    var indice = Math.min(11, Math.floor(l / 30));
    var grado = l - indice * 30;
    var cercaDelInicio = grado < 15;
    return {
      margen: cercaDelInicio ? grado : 30 - grado,
      vecino: SIGNOS[cercaDelInicio ? (indice + 11) % 12 : (indice + 1) % 12]
    };
  }

  /** La fase de la Luna a partir de las longitudes del Sol y de la Luna. */
  function faseLunar(lonSol, lonLuna) {
    comprobarNumero(lonSol, 'lonSol');
    comprobarNumero(lonLuna, 'lonLuna');
    var elongacion = normalizar(lonLuna - lonSol);
    return {
      fase: FASES[Math.floor(normalizar(elongacion + 22.5) / 45)],
      elongacion: elongacion,
      iluminacion: (1 - Math.cos(elongacion * RAD)) / 2
    };
  }

  /**
   * Todo para un instante (día juliano en UT): longitud, signo y grado de cada cuerpo, y la fase de la Luna. Cada
   * cuerpo trae además qué tan cerca está del límite de su signo (`margen_grados`, y el `signo_vecino` al otro lado)
   * y `dudoso`: verdadero si ese margen es menor que la incertidumbre del cálculo, o sea, si el signo real podría ser
   * el vecino.
   */
  function posiciones(jdUT, sistema) {
    var s = sistema === undefined ? 'tropical' : sistema;
    comprobarSistema(s);
    var lon = longitudes(jdUT);
    var cuerpos = {};
    CUERPOS.forEach(function (c) {
      var g = signoDeLongitud(lon[c], s, jdUT);
      var mostrada = normalizar(lon[c] - (s === 'sideral' ? ayanamsa(jdUT) : 0));
      var m = margenDeSigno(mostrada);
      var inc = incertidumbre(c, jdUT);
      cuerpos[c] = {
        longitud: mostrada, signo: g.signo, grado: g.grado,
        margen_grados: m.margen, signo_vecino: m.vecino, incertidumbre_grados: inc, dudoso: m.margen < inc
      };
    });
    return { jd: jdUT, sistema: s, cuerpos: cuerpos, luna: faseLunar(lon.sol, lon.luna) };
  }

  /**
   * Los signos por los que pasa cada cuerpo entre dos instantes, en orden de aparición, mirando cada hora. No basta
   * comparar el principio con el final: un planeta que cruza el límite de un signo y retrocede el mismo día
   * (movimiento retrógrado en la cúspide) empieza y termina en el mismo signo, pero estuvo en el otro.
   */
  function signosDelDia(jdInicio, sistema) {
    var signos = {};
    CUERPOS.forEach(function (c) { signos[c] = []; });
    for (var h = 0; h <= 24; h++) {
      var jd = h === 24 ? jdInicio + 1 - 1e-9 : jdInicio + h / 24;
      var lon = longitudes(jd);
      CUERPOS.forEach(function (c) {
        var s = signoDeLongitud(lon[c], sistema, jd).signo;
        if (signos[c].indexOf(s) === -1) signos[c].push(s);
      });
    }
    return signos;
  }

  /** El año de «estilo antiguo» solo existe desde el año 1 d. C.; el mes y el día, como en validarFecha (que no mira si existe). */
  function comprobarFechaDeEstiloAntiguo(anio, mes, dia) {
    comprobarEntero(anio, 'anio');
    comprobarEntero(mes, 'mes');
    comprobarEntero(dia, 'dia');
    if (anio < 1) throw new RangeError('el año de estilo antiguo solo existe desde el año 1 d. C., no ' + anio);
    if (mes < 1 || mes > 12) throw new RangeError('mes debe estar entre 1 y 12, no ' + mes);
    if (dia < 1 || dia > 31) throw new RangeError('dia debe estar entre 1 y 31, no ' + dia);
  }

  /** ¿Es una fecha anterior al 25 de marzo? (El año de «estilo antiguo» empezaba ese día.) */
  function antesDel25DeMarzo(mes, dia) {
    return mes < 3 || (mes === 3 && dia < 25);
  }

  /**
   * El año moderno de una fecha escrita en «estilo antiguo», con el año empezando el 25 de marzo (Inglaterra y sus
   * colonias hasta 1751, Escocia hasta 1599, y otros lugares con otras fechas): el 1 de febrero de «1731» es, para el
   * calendario de hoy, el 1 de febrero de 1732. Del 25 de marzo al 31 de diciembre, el año es el mismo.
   */
  function anioDeEstiloAntiguo(anio, mes, dia) {
    comprobarFechaDeEstiloAntiguo(anio, mes, dia);
    return antesDel25DeMarzo(mes, dia) ? anio + 1 : anio;
  }

  /**
   * La doble fecha con que se anotaban los días de enero al 24 de marzo (1731/32), o null si la fecha no la lleva. Solo
   * tiene sentido para fechas del calendario juliano escritas en un lugar donde el año empezaba el 25 de marzo.
   */
  function dobleFecha(anio, mes, dia) {
    comprobarFechaDeEstiloAntiguo(anio, mes, dia);
    if (!antesDel25DeMarzo(mes, dia)) return null;
    var siguiente = anio + 1;
    return anio + '/' + (siguiente % 100 === 0 ? siguiente : ('0' + (((siguiente % 100) + 100) % 100)).slice(-2));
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
    var o = opciones || {};
    var sistema = o.sistema === undefined ? 'tropical' : o.sistema;
    comprobarSistema(sistema);
    var zona = o.zona === undefined ? 0 : o.zona;
    if (typeof zona !== 'number' || !isFinite(zona) || zona < -14 || zona > 14) {
      throw new RangeError('zona debe estar entre -14 y 14 horas');
    }
    var anioCalculo = anio;
    if (o.anioDesdeMarzo !== undefined && typeof o.anioDesdeMarzo !== 'boolean') throw new TypeError('anioDesdeMarzo debe ser verdadero o falso');
    if (o.anioDesdeMarzo) {
      comprobarCalendario(calendario);
      if (calendario !== 'juliano') throw new RangeError("anioDesdeMarzo solo vale con el calendario 'juliano'");
      anioCalculo = anioDeEstiloAntiguo(anio, mes, dia);
    }
    var jd0 = validarFecha(anioCalculo, mes, dia, calendario) - zona / 24;
    var fechaCalculada = { anio: anioCalculo, mes: mes, dia: dia, calendario: calendario };
    if (o.hora !== undefined && o.hora !== null) {
      if (typeof o.hora !== 'number' || !isFinite(o.hora) || o.hora < 0 || o.hora >= 24) {
        throw new RangeError('hora debe estar entre 0 (incluida) y 24');
      }
      var uno = posiciones(jd0 + o.hora / 24, sistema);
      uno.preciso = true;
      uno.signos = {};
      CUERPOS.forEach(function (c) { uno.signos[c] = [uno.cuerpos[c].signo]; });
      uno.fecha_calculada = fechaCalculada;
      return uno;
    }
    var mediodia = posiciones(jd0 + 0.5, sistema);
    mediodia.preciso = false;
    mediodia.signos = signosDelDia(jd0, sistema);
    mediodia.fecha_calculada = fechaCalculada;
    return mediodia;
  }

  return {
    ANIO_MINIMO: ANIO_MINIMO,
    ANIO_MAXIMO: ANIO_MAXIMO,
    CALENDARIOS: CALENDARIOS,
    SISTEMAS: SISTEMAS,
    CUERPOS: CUERPOS,
    SIGNOS: SIGNOS,
    FASES: FASES,
    JD_REFORMA: JD_REFORMA,
    JD_MINIMO: JD_MINIMO,
    JD_MAXIMO: JD_MAXIMO,
    VERSION: MODELO.version,
    anioAstronomico: anioAstronomico,
    diaJuliano: diaJuliano,
    fechaDeDiaJuliano: fechaDeDiaJuliano,
    validarFecha: validarFecha,
    convertirFecha: convertirFecha,
    deltaT: deltaT,
    ayanamsa: ayanamsa,
    longitudes: longitudes,
    signoDeLongitud: signoDeLongitud,
    incertidumbre: incertidumbre,
    margenDeSigno: margenDeSigno,
    anioDeEstiloAntiguo: anioDeEstiloAntiguo,
    dobleFecha: dobleFecha,
    faseLunar: faseLunar,
    posiciones: posiciones,
    posicionesDeUnaFecha: posicionesDeUnaFecha
  };
}));
