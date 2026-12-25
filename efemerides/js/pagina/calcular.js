/* Calcula las posiciones para lo que escribió la persona y redacta el resultado: título, equivalencias, una fila por astro y la Luna. */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(
      require('../efemerides.js'), require('./textos.js'), require('./formato.js'),
      require('./leer-fecha.js'), require('./avisos-de-calendario.js'), require('./cielo.js'),
      require('./lugar.js')
    );
  } else {
    raiz.EfemeridesPaginaModulos = raiz.EfemeridesPaginaModulos || {};
    var m = raiz.EfemeridesPaginaModulos;
    m.calcular = fabrica(raiz.Efemerides, m.textos, m.formato, m.leerFecha, m.avisosDeCalendario, m.cielo, m.lugar);
  }
}(typeof self !== 'undefined' ? self : this, function (E, TEXTOS, F, LEER, AVISOS, CIELO, LUGAR) {
  'use strict';

  /**
   * Lo que la página pone en la hora o en la zona cuando hay algo escrito que no es un número: nunca se toma por «vacío».
   * @deprecated desde el 24 dic 2026: los campos son de texto y llega lo escrito tal cual; F.numero() lo rechaza.
   */
  var ILEGIBLE = 'ilegible';

  /**
   * Las opciones de E.posicionesDeUnaFecha desde lo escrito: hora (o ninguna), zona (0 si está vacía) y zodiaco. Lanza
   * RangeError, con un mensaje para mostrar, si la hora o la zona no son un número o se salen de su rango.
   */
  function leerOpciones(valores, anioDesdeMarzo) {
    var hora = F.estaVacio(valores.hora) ? undefined : F.numero(valores.hora);
    if (hora !== undefined && !(hora >= 0 && hora < 24)) {
      throw new RangeError('Escribe la hora como un número de 0 a 23,99, con los minutos en decimales (las 14:30 son 14,5), o déjala vacía.');
    }
    var zona = F.estaVacio(valores.zona) ? 0 : F.numero(valores.zona);
    if (!(zona >= -14 && zona <= 14)) {
      throw new RangeError('Escribe la diferencia con UT como un número de horas entre -14 y 14 (en Colombia, -5).');
    }
    return {
      hora: hora,
      zona: zona,
      sistema: valores.sistema === undefined ? 'tropical' : valores.sistema,
      anioDesdeMarzo: anioDesdeMarzo
    };
  }

  function tituloDe(fecha, anioDesdeMarzo, resultado, valores) {
    var titulo = F.fechaTexto(fecha) + ' (' + fecha.calendario + (anioDesdeMarzo ? ', estilo antiguo' : '') + ')';
    if (resultado.preciso) titulo += ', a las ' + String(valores.hora).trim().replace('.', ',') + ' h';
    return titulo;
  }

  /** La línea de equivalencias: el zodiaco, la fecha en el otro calendario y los avisos de la doble fecha. */
  function equivalenteDe(fecha, anioDesdeMarzo, resultado, dobleFecha) {
    var calculada = resultado.fecha_calculada; // la misma fecha, o el año siguiente si era de estilo antiguo
    var otroCalendario = fecha.calendario === 'gregoriano' ? 'juliano' : 'gregoriano';
    var enOtroCalendario = E.convertirFecha(calculada.anio, calculada.mes, calculada.dia, calculada.calendario, otroCalendario);
    var texto = 'Zodiaco ' + resultado.sistema + '. ';
    if (anioDesdeMarzo) texto += 'El año empezaba el 25 de marzo: se calculó para el ' + F.fechaTexto(calculada) + '. ';
    texto += 'En el calendario ' + otroCalendario + ' es el ' + F.fechaTexto(enOtroCalendario);
    if (dobleFecha && !anioDesdeMarzo) {
      texto += '. Ojo: los documentos ingleses de esos meses se anotaban con doble fecha (' + dobleFecha + ') porque el año empezaba el 25 de marzo; si el año que tienes es el primero de la pareja, marca «El año empezaba el 25 de marzo».';
    }
    return texto;
  }

  /** El aviso de cúspide de un astro (o cadena vacía): solo si el signo vecino no está ya entre los que muestra la fila. */
  function avisoDeCuspide(astro, signosMostrados) {
    if (!astro.dudoso || signosMostrados.indexOf(astro.signo_vecino) !== -1) return '';
    var vecino = F.nombreSinSimbolo(astro.signo_vecino);
    return 'Muy cerca del límite con ' + vecino + ' (a ' + F.grados(astro.margen_grados) + '; el cálculo tiene ±' +
      F.grados(astro.incertidumbre_grados) + '): podría ser ' + vecino + '.';
  }

  /** La ficha del astro en el visor de astros-3d/. No lleva la fecha: la dirección acaba en el historial y en los registros. */
  function enlaceAlVisor(id) { return '../astros-3d/index.html#' + id; }

  function filasDe(resultado) {
    var movimientos = E.movimientos(resultado.jd);
    return E.CUERPOS.map(function (id) {
      var astro = resultado.cuerpos[id];
      return {
        id: id, astro: TEXTOS.ASTROS[id], enlace: enlaceAlVisor(id), signos: F.nombresDeSignos(resultado.signos[id]),
        grado: F.gradosHasta(astro.grado, 30), longitud: F.gradosHasta(astro.longitud, 360), aviso: avisoDeCuspide(astro, resultado.signos[id]),
        movimiento: TEXTOS.MOVIMIENTOS[movimientos[id].estado]
      };
    });
  }

  function textoDeLaLuna(resultado) {
    return 'Luna: ' + TEXTOS.FASES[resultado.luna.fase] + ', iluminada al ' + Math.round(resultado.luna.iluminacion * 100) + ' %.' +
      (resultado.preciso ? '' : ' Sin hora, la Luna se muestra a mediodía; si cambia de signo ese día, salen los dos con una flecha.');
  }

  /**
   * Lanza si el día no existe en ese calendario, con la fecha escrita como la lee la persona. El núcleo también lo comprueba,
   * pero su mensaje lleva el año astronómico: para el 44 a. C. diría «-43», que nadie escribió.
   */
  function comprobarQueExiste(fecha, anioDesdeMarzo) {
    var anio = anioDesdeMarzo ? E.anioDeEstiloAntiguo(fecha.anio, fecha.mes, fecha.dia) : fecha.anio;
    var deVuelta = E.fechaDeDiaJuliano(E.diaJuliano(anio, fecha.mes, fecha.dia, fecha.calendario), fecha.calendario);
    if (deVuelta.dia !== fecha.dia) {
      throw new RangeError('El ' + F.fechaTexto(fecha) + ' no existe en el calendario ' + fecha.calendario + '.');
    }
  }

  /** Lo que muestra la página: título, equivalencias, una fila por astro (con su aviso de cúspide si toca), la Luna y lo que rodea a la fecha. */
  function calcular(valores) {
    var fecha = LEER.leerFecha(valores);
    var anioDesdeMarzo = !!valores.estiloAntiguo && AVISOS.estiloAntiguoDisponible(valores);
    comprobarQueExiste(fecha, anioDesdeMarzo);
    var opciones = leerOpciones(valores, anioDesdeMarzo);
    var lugar = LUGAR.leerLugar(valores);
    var resultado = E.posicionesDeUnaFecha(fecha.anio, fecha.mes, fecha.dia, fecha.calendario, opciones);
    var dobleFecha = AVISOS.enEpocaDeEstiloAntiguo(fecha) ? E.dobleFecha(fecha.anio, fecha.mes, fecha.dia) : null;
    return {
      titulo: tituloDe(fecha, anioDesdeMarzo, resultado, valores),
      equivalente: equivalenteDe(fecha, anioDesdeMarzo, resultado, dobleFecha),
      filas: filasDe(resultado),
      luna: textoDeLaLuna(resultado),
      sol: LUGAR.textoDelSol(lugar, resultado.fecha_calculada, opciones.zona),
      cielo: CIELO.cieloDe(resultado, opciones.zona),
      estiloAntiguo: anioDesdeMarzo,
      dobleFecha: dobleFecha,
      resultado: resultado
    };
  }

  return { ILEGIBLE: ILEGIBLE, calcular: calcular };
}));
