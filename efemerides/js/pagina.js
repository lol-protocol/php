/*
 * La lógica de index.html sin tocar el DOM: leer lo que escribió la persona, validarlo, calcular y devolver el texto
 * listo para mostrar. La página solo pinta lo que sale de aquí; así se prueba en Node, sin navegador.
 *
 * Los valores llegan como los entregan los campos del formulario (texto): { anio, mes, dia, era, calendario, hora,
 * zona, sistema, estiloAntiguo }. Nada sale de la máquina y nada se guarda.
 */
(function (raiz, fabrica) {
  if (typeof module === 'object' && module.exports) {
    module.exports = fabrica(require('./efemerides.js'));
  } else {
    raiz.EfemeridesPagina = fabrica(raiz.Efemerides);
  }
}(typeof self !== 'undefined' ? self : this, function (E) {
  'use strict';

  var MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
  var SIGNOS = {
    aries: '♈ Aries', tauro: '♉ Tauro', geminis: '♊ Géminis', cancer: '♋ Cáncer', leo: '♌ Leo', virgo: '♍ Virgo',
    libra: '♎ Libra', escorpio: '♏ Escorpio', sagitario: '♐ Sagitario', capricornio: '♑ Capricornio', acuario: '♒ Acuario', piscis: '♓ Piscis'
  };
  var ASTROS = {
    sol: 'Sol', luna: 'Luna', mercurio: 'Mercurio', venus: 'Venus', marte: 'Marte', jupiter: 'Júpiter',
    saturno: 'Saturno', urano: 'Urano', neptuno: 'Neptuno'
  };
  var FASES = {
    nueva: 'luna nueva', creciente: 'creciente', cuarto_creciente: 'cuarto creciente', gibosa_creciente: 'gibosa creciente',
    llena: 'luna llena', gibosa_menguante: 'gibosa menguante', cuarto_menguante: 'cuarto menguante', menguante: 'menguante'
  };

  function nombreDeSigno(ids) { return ids.map(function (s) { return SIGNOS[s]; }).join(' → '); }
  function nombreSimple(id) { return SIGNOS[id].replace(/^\S+ /, ''); }
  function grados(x) { return x.toFixed(2).replace('.', ',') + '°'; }
  function fechaTexto(f) {
    return f.dia + ' de ' + MESES[f.mes - 1] + ' de ' + (f.anio > 0 ? f.anio + ' d. C.' : (1 - f.anio) + ' a. C.');
  }

  /**
   * La fecha tal como la escribió la persona: { anio (astronómico), mes, dia, calendario, anioEscrito }. Lanza RangeError,
   * con un mensaje para mostrar, si no es un número entero o si cae fuera del rango.
   */
  function leerFecha(v) {
    var anioTexto = String(v.anio === undefined || v.anio === null ? '' : v.anio).trim();
    var anio = Number(anioTexto);
    if (anioTexto === '' || !isFinite(anio) || Math.floor(anio) !== anio || anio < 1) {
      throw new RangeError('Escribe el año como un número entero desde 1 (el «a. C.» se elige en «Era»).');
    }
    var era = v.era === undefined ? 'dC' : v.era;
    if (era !== 'dC' && era !== 'aC') throw new RangeError("La era debe ser 'dC' o 'aC'.");
    if (anio > (era === 'aC' ? 3001 : 3000)) throw new RangeError('El año debe estar entre 3001 a. C. y 3000 d. C.');
    var dia = Number(v.dia);
    var mes = Number(v.mes);
    if (!isFinite(dia) || Math.floor(dia) !== dia || dia < 1 || dia > 31) throw new RangeError('El día debe ser un número entero de 1 a 31.');
    if (!isFinite(mes) || Math.floor(mes) !== mes || mes < 1 || mes > 12) throw new RangeError('El mes debe estar entre 1 y 12.');
    var calendario = v.calendario === undefined ? 'gregoriano' : v.calendario;
    return { anio: E.anioAstronomico(anio, era), mes: mes, dia: dia, calendario: calendario };
  }

  /**
   * ¿Tiene sentido ofrecer «el año empezaba el 25 de marzo»? Solo con el calendario juliano y de enero al 24 de marzo (el
   * resto del año no cambia). Con una fecha que no se pueda leer, no.
   */
  function estiloAntiguoDisponible(v) {
    try {
      var f = leerFecha(v);
      return f.calendario === 'juliano' && E.anioDeEstiloAntiguo(f.anio, f.mes, f.dia) !== f.anio;
    } catch (e) {
      return false;
    }
  }

  /** Un aviso sobre el calendario elegido, o cadena vacía si no hace falta ninguno. */
  function notaDelCalendario(v) {
    try {
      var f = leerFecha(v);
      var jd = E.diaJuliano(f.anio, f.mes, f.dia, f.calendario);
      if (f.calendario === 'gregoriano' && jd < E.JD_REFORMA) {
        return 'Esa fecha es anterior a la reforma de 1582: el calendario gregoriano se aplica hacia atrás, como lo hacen los astrónomos. Si el documento es de la época, lo normal es que use el juliano.';
      }
      if (f.calendario === 'juliano' && jd >= E.JD_REFORMA) {
        return 'El calendario juliano siguió en uso en muchos lugares después de 1582. Si el documento es de un país que ya usaba el gregoriano, elige este.';
      }
    } catch (e) {
      return '';
    }
    return '';
  }

  /** Lo que muestra la página: título, equivalencias, una fila por astro (con su aviso de cúspide si toca) y la Luna. */
  function calcular(v) {
    var f = leerFecha(v);
    var antiguo = !!v.estiloAntiguo && estiloAntiguoDisponible(v);
    var hora = v.hora === undefined || v.hora === null || String(v.hora).trim() === '' ? undefined : Number(v.hora);
    var zona = v.zona === undefined || v.zona === null || String(v.zona).trim() === '' ? 0 : Number(v.zona);
    var sistema = v.sistema === undefined ? 'tropical' : v.sistema;
    var p = E.posicionesDeUnaFecha(f.anio, f.mes, f.dia, f.calendario, { hora: hora, zona: zona, sistema: sistema, anioDesdeMarzo: antiguo });
    var c = p.fecha_calculada; // la fecha con que se calculó: la misma, o el año siguiente si era de estilo antiguo
    var otro = f.calendario === 'gregoriano' ? 'juliano' : 'gregoriano';
    var equiv = E.convertirFecha(c.anio, c.mes, c.dia, c.calendario, otro);

    var titulo = fechaTexto(f) + ' (' + f.calendario + (antiguo ? ', estilo antiguo' : '') + ')';
    if (p.preciso) titulo += ', a las ' + String(v.hora).trim().replace('.', ',') + ' h';

    var equivalente = 'Zodiaco ' + p.sistema + '. ';
    if (antiguo) equivalente += 'El año empezaba el 25 de marzo: se calculó para el ' + fechaTexto(c) + '. ';
    equivalente += 'En el calendario ' + otro + ' es el ' + fechaTexto(equiv);
    var doble = f.calendario === 'juliano' ? E.dobleFecha(f.anio, f.mes, f.dia) : null;
    if (doble && !antiguo) {
      equivalente += '. Ojo: los documentos ingleses de esos meses se anotaban con doble fecha (' + doble + ') porque el año empezaba el 25 de marzo; si el año que tienes es el primero de la pareja, marca «El año empezaba el 25 de marzo».';
    }

    var filas = E.CUERPOS.map(function (id) {
      var q = p.cuerpos[id];
      var aviso = '';
      if (q.dudoso && p.signos[id].indexOf(q.signo_vecino) === -1) {
        aviso = 'Muy cerca del límite con ' + nombreSimple(q.signo_vecino) + ' (a ' + grados(q.margen_grados) + '; el cálculo tiene ±' +
          grados(q.incertidumbre_grados) + '): podría ser ' + nombreSimple(q.signo_vecino) + '.';
      }
      return { id: id, astro: ASTROS[id], signos: nombreDeSigno(p.signos[id]), grado: grados(q.grado), longitud: grados(q.longitud), aviso: aviso };
    });

    var luna = 'Luna: ' + FASES[p.luna.fase] + ', iluminada al ' + Math.round(p.luna.iluminacion * 100) + ' %.' +
      (p.preciso ? '' : ' Sin hora, la Luna se muestra a mediodía; si cambia de signo ese día, salen los dos con una flecha.');

    return { titulo: titulo, equivalente: equivalente, filas: filas, luna: luna, estiloAntiguo: antiguo, dobleFecha: doble, resultado: p };
  }

  return {
    MESES: MESES, leerFecha: leerFecha, estiloAntiguoDisponible: estiloAntiguoDisponible,
    notaDelCalendario: notaDelCalendario, calcular: calcular, fechaTexto: fechaTexto, grados: grados
  };
}));
