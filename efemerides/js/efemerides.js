/*
 * Efemérides aproximadas: dónde estaban el Sol, la Luna y los planetas en una fecha, con un error de
 * una fracción de grado. Todo se calcula aquí, en el navegador o en Node: la fecha no sale de la máquina
 * y no se guarda nada.
 *
 * Este archivo es solo la fachada: junta en un objeto lo que cada módulo de js/nucleo/ calcula.
 *
 *   constantes, matematicas, validacion   lo que comparte todo el núcleo
 *   calendario, tiempo                    días julianos, fechas de los dos calendarios y ΔT
 *   planetas, luna                        el Sol y los siete planetas (JPL), la Luna (Meeus) y sus fases
 *   zodiaco                               signo tropical y sideral, margen al límite e incertidumbre
 *   estilo-antiguo                        el año que empezaba el 25 de marzo y la doble fecha
 *   posiciones, posiciones-de-una-fecha   todo junto, para un instante y para una fecha de calendario
 *   movimiento, angulos                   qué planetas retroceden y qué ángulos forman los cuerpos entre sí
 *   lunas-cercanas, estaciones            lunas nuevas y llenas, y solsticios y equinoccios (con busqueda)
 *   eclipses                              eclipses de Sol y de Luna cercanos (Meeus, cap. 54)
 *   salida-puesta                         salida y puesta del Sol en un lugar (solo en JS, sin port a PHP)
 *
 * Los planetas usan los elementos keplerianos aproximados del JPL (Standish y Williams): la Tabla 1 entre
 * 1800 y 2050 y la Tabla 2 (con sus términos extra) fuera de ese tramo, de 3000 a. C. a 3000 d. C. La Luna usa
 * los 32 términos mayores de la serie de Meeus. Los datos están en datos/estatico/modelo.json (datos/generado/modelo.js es su
 * copia generada); en js/nucleo/ solo hay funciones puras.
 *
 * Es un cálculo astronómico, no una lectura astrológica: no dice nada del carácter de nadie.
 *
 * Años: se usa el año astronómico, el que tiene año 0 (1 a. C. = 0, 2 a. C. = -1). anioAstronomico() lo
 * convierte desde «a. C.».
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica({
      constantes: require('./nucleo/constantes.js'),
      calendario: require('./nucleo/calendario.js'),
      tiempo: require('./nucleo/tiempo.js'),
      zodiaco: require('./nucleo/zodiaco.js'),
      luna: require('./nucleo/luna.js'),
      estiloAntiguo: require('./nucleo/estilo-antiguo.js'),
      posiciones: require('./nucleo/posiciones.js'),
      posicionesDeUnaFecha: require('./nucleo/posiciones-de-una-fecha.js'),
      movimiento: require('./nucleo/movimiento.js'),
      lunasCercanas: require('./nucleo/lunas-cercanas.js'),
      estaciones: require('./nucleo/estaciones.js'),
      angulos: require('./nucleo/angulos.js'),
      eclipses: require('./nucleo/eclipses.js'),
      salidaPuesta: require('./nucleo/salida-puesta.js')
    });
  } else {
    raiz.Efemerides = fabrica(raiz.EfemeridesNucleo);
  }
}(typeof self !== 'undefined' ? self : this, function (nucleo) {
  'use strict';

  var C = nucleo.constantes;

  return {
    ANIO_MINIMO: C.ANIO_MINIMO,
    ANIO_MAXIMO: C.ANIO_MAXIMO,
    CALENDARIOS: C.CALENDARIOS,
    SISTEMAS: C.SISTEMAS,
    CUERPOS: C.CUERPOS,
    SIGNOS: C.SIGNOS,
    FASES: C.FASES,
    JD_REFORMA: C.JD_REFORMA,
    JD_MINIMO: nucleo.calendario.JD_MINIMO,
    JD_MAXIMO: nucleo.calendario.JD_MAXIMO,
    VERSION: C.MODELO.version,
    anioAstronomico: nucleo.calendario.anioAstronomico,
    diaJuliano: nucleo.calendario.diaJuliano,
    fechaDeDiaJuliano: nucleo.calendario.fechaDeDiaJuliano,
    validarFecha: nucleo.calendario.validarFecha,
    convertirFecha: nucleo.calendario.convertirFecha,
    deltaT: nucleo.tiempo.deltaT,
    ayanamsa: nucleo.zodiaco.ayanamsa,
    longitudes: nucleo.posiciones.longitudes,
    signoDeLongitud: nucleo.zodiaco.signoDeLongitud,
    incertidumbre: nucleo.zodiaco.incertidumbre,
    margenDeSigno: nucleo.zodiaco.margenDeSigno,
    anioDeEstiloAntiguo: nucleo.estiloAntiguo.anioDeEstiloAntiguo,
    dobleFecha: nucleo.estiloAntiguo.dobleFecha,
    faseLunar: nucleo.luna.faseLunar,
    posiciones: nucleo.posiciones.posiciones,
    posicionesDeUnaFecha: nucleo.posicionesDeUnaFecha.posicionesDeUnaFecha,
    movimientos: nucleo.movimiento.movimientos,
    lunasCercanas: nucleo.lunasCercanas.lunasCercanas,
    eclipsesCercanos: nucleo.eclipses.eclipsesCercanos,
    estacionesDelAnio: nucleo.estaciones.estacionesDelAnio,
    angulosEntreAstros: nucleo.angulos.angulosEntreAstros,
    salidaYPuesta: nucleo.salidaPuesta.salidaYPuesta
  };
}));
