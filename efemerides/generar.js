#!/usr/bin/env node
/*
 * Genera lo que se deriva de datos/modelo.json y de js/efemerides.js:
 *   - js/datos.js: la copia del modelo que carga el navegador (que abre index.html sin servidor, sin fetch);
 *   - datos/vectores.json: las respuestas de JS que el port a PHP tiene que repetir (php/pruebas/ejecutar.php).
 *
 * Uso, desde esta carpeta:
 *   node generar.js              escribe los dos archivos
 *   node generar.js --comprobar  no escribe: sale con 1 si alguno no está al día; con 2 si el argumento no se conoce
 */
'use strict';

var fs = require('fs');
var path = require('path');

var RAIZ = __dirname;
var ARCHIVOS = {
  datos: path.join(RAIZ, 'js', 'datos.js'),
  vectores: path.join(RAIZ, 'datos', 'vectores.json')
};

var args = process.argv.slice(2);
var comprobar = args.indexOf('--comprobar') !== -1;
var desconocidos = args.filter(function (a) { return a !== '--comprobar'; });
if (desconocidos.length) {
  console.error('Argumento desconocido: ' + desconocidos.join(' ') + '\nUso: node generar.js [--comprobar]');
  process.exit(2);
}

function redondear(x) { return Math.round(x * 1e9) / 1e9; }

function textoDeDatos(modelo) {
  return "// GENERADO por generar.js desde datos/modelo.json: no lo edites a mano.\n" +
    "(function (raiz, fabrica) {\n" +
    "  if (typeof module === 'object' && module.exports) module.exports = fabrica();\n" +
    "  else raiz.EfemeridesDatos = fabrica();\n" +
    "}(typeof self !== 'undefined' ? self : this, function () {\n" +
    "  return " + JSON.stringify(modelo) + ";\n" +
    "}));\n";
}

function vectoresDe(E) {
  var v = { version: E.VERSION };

  // Fechas válidas: la fecha, su calendario y su día juliano.
  var validas = [
    ['gregoriano', 2000, 1, 1], ['gregoriano', 1987, 1, 27], ['gregoriano', 1900, 3, 1],
    ['juliano', 1900, 2, 29], ['gregoriano', 2000, 2, 29], ['gregoriano', 1582, 10, 15],
    ['juliano', 1582, 10, 4], ['juliano', 1582, 10, 10], ['gregoriano', 1582, 10, 10],
    ['juliano', 1752, 9, 2], ['gregoriano', 1752, 9, 14], ['juliano', 1000, 1, 1],
    ['juliano', 1, 1, 1], ['juliano', 0, 12, 31], ['juliano', -44, 3, 15],
    ['juliano', -3000, 1, 1], ['gregoriano', 3000, 12, 31], ['gregoriano', -3000, 1, 1],
    ['juliano', 3000, 12, 31], ['gregoriano', 1918, 2, 14], ['juliano', 1918, 2, 1]
  ];
  v.fechas_validas = validas.map(function (f) {
    return { calendario: f[0], anio: f[1], mes: f[2], dia: f[3], jd: E.validarFecha(f[1], f[2], f[3], f[0]) };
  });

  // Fechas que no existen o están fuera de rango: tienen que lanzar.
  v.fechas_invalidas = [
    ['gregoriano', 1900, 2, 29], ['gregoriano', 2023, 2, 29], ['juliano', 1901, 2, 29],
    ['gregoriano', 2024, 4, 31], ['gregoriano', 2024, 13, 1], ['gregoriano', 2024, 0, 1],
    ['gregoriano', 2024, 1, 0], ['gregoriano', 2024, 1, 32], ['gregoriano', -3001, 1, 1],
    ['juliano', 3001, 1, 1], ['antiguo', 2000, 1, 1]
  ].map(function (f) {
    var lanzo = false;
    try { E.validarFecha(f[1], f[2], f[3], f[0]); } catch (e) { lanzo = true; }
    if (!lanzo) throw new Error('la fecha inválida ' + f.join('-') + ' no lanzó');
    return { calendario: f[0], anio: f[1], mes: f[2], dia: f[3] };
  });

  // Cambio de calendario.
  var cambios = [
    ['gregoriano', 1582, 10, 15, 'juliano'], ['juliano', 1582, 10, 4, 'gregoriano'],
    ['juliano', 1752, 9, 2, 'gregoriano'], ['gregoriano', 2000, 1, 1, 'juliano'],
    ['juliano', 1, 1, 1, 'gregoriano'], ['gregoriano', 1918, 2, 14, 'juliano'],
    ['juliano', 1900, 2, 29, 'gregoriano'], ['gregoriano', 1987, 1, 27, 'gregoriano']
  ];
  v.conversiones = cambios.map(function (c) {
    var r = E.convertirFecha(c[1], c[2], c[3], c[0], c[4]);
    return { desde: c[0], anio: c[1], mes: c[2], dia: c[3], hacia: c[4], resultado: [r.anio, r.mes, r.dia] };
  });

  // Era → año astronómico.
  v.eras = [[1, 'dC'], [2024, 'dC'], [1, 'aC'], [44, 'aC'], [3001, 'aC']].map(function (e) {
    return { anio: e[0], era: e[1], astronomico: E.anioAstronomico(e[0], e[1]) };
  });

  // Posiciones en instantes: los extremos del rango, el cambio de tabla del JPL (T = -2 y T = 0,5) y fechas corrientes.
  var J = 2451545.0;
  var instantes = [
    J, J + 0.3, J - 36525 * 2 + 0.001, J - 36525 * 2 - 0.001, J + 36525 * 0.5 - 0.001, J + 36525 * 0.5 + 0.001,
    E.diaJuliano(-3000, 1, 1, 'juliano') + 1, E.diaJuliano(3000, 12, 30, 'gregoriano'),
    E.diaJuliano(1582, 10, 15, 'gregoriano') + 0.5, E.diaJuliano(1987, 1, 27, 'gregoriano') + 0.25,
    E.diaJuliano(1900, 6, 21, 'gregoriano') + 0.9, E.diaJuliano(1969, 7, 20, 'gregoriano') + 0.8,
    E.diaJuliano(1066, 10, 14, 'juliano') + 0.5, E.diaJuliano(-44, 3, 15, 'juliano') + 0.5,
    E.diaJuliano(1, 1, 1, 'juliano') + 0.5, E.diaJuliano(-1000, 5, 5, 'juliano') + 0.1,
    E.diaJuliano(2024, 12, 21, 'gregoriano') + 0.4, E.diaJuliano(2030, 3, 20, 'gregoriano') + 0.6
  ];
  v.posiciones = [];
  instantes.forEach(function (jd) {
    E.SISTEMAS.forEach(function (sistema) {
      var p = E.posiciones(jd, sistema);
      var cuerpos = {};
      E.CUERPOS.forEach(function (c) {
        var q = p.cuerpos[c];
        cuerpos[c] = {
          longitud: redondear(q.longitud), signo: q.signo, grado: redondear(q.grado),
          margen_grados: redondear(q.margen_grados), signo_vecino: q.signo_vecino,
          incertidumbre_grados: q.incertidumbre_grados, dudoso: q.dudoso
        };
      });
      v.posiciones.push({
        jd: jd, sistema: sistema, cuerpos: cuerpos,
        luna: { fase: p.luna.fase, elongacion: redondear(p.luna.elongacion), iluminacion: redondear(p.luna.iluminacion) }
      });
    });
  });

  // Una fecha con o sin hora: los signos posibles y si es exacta.
  var dias = [
    { calendario: 'gregoriano', anio: 1987, mes: 1, dia: 27, opciones: {} },
    { calendario: 'gregoriano', anio: 1987, mes: 1, dia: 27, opciones: { hora: 14.5, zona: -5 } },
    { calendario: 'gregoriano', anio: 2024, mes: 3, dia: 20, opciones: { sistema: 'sideral' } },
    { calendario: 'juliano', anio: 1066, mes: 10, dia: 14, opciones: {} },
    { calendario: 'gregoriano', anio: 1918, mes: 2, dia: 14, opciones: { hora: 0, zona: 3 } },
    { calendario: 'juliano', anio: -44, mes: 3, dia: 15, opciones: { hora: 12, sistema: 'sideral' } },
    { calendario: 'gregoriano', anio: 2000, mes: 1, dia: 6, opciones: {} },
    { calendario: 'gregoriano', anio: 2000, mes: 1, dia: 21, opciones: { zona: 9 } },
    { calendario: 'juliano', anio: 3000, mes: 12, dia: 31, opciones: { hora: 23.5, zona: -14 } },
    { calendario: 'gregoriano', anio: 3000, mes: 12, dia: 31, opciones: { hora: 23.5, zona: -14 } },
    { calendario: 'juliano', anio: -3000, mes: 1, dia: 1, opciones: { hora: 0, zona: 14 } },
    { calendario: 'gregoriano', anio: -3000, mes: 1, dia: 1, opciones: { hora: 0, zona: 14 } },
    { calendario: 'juliano', anio: 3000, mes: 12, dia: 31, opciones: {} },
    // Mercurio cruza la frontera Capricornio–Acuario y retrocede dentro del mismo día (o casi): miran cada hora.
    { calendario: 'gregoriano', anio: 1970, mes: 1, dia: 4, opciones: {} },
    // Año de «estilo antiguo» (empieza el 25 de marzo): enero a 24 de marzo se calcula para el año siguiente.
    { calendario: 'juliano', anio: 1731, mes: 2, dia: 1, opciones: { anioDesdeMarzo: true } },
    { calendario: 'juliano', anio: 1731, mes: 3, dia: 24, opciones: { anioDesdeMarzo: true, hora: 12 } },
    { calendario: 'juliano', anio: 1731, mes: 3, dia: 25, opciones: { anioDesdeMarzo: true, hora: 12 } },
    { calendario: 'juliano', anio: 1731, mes: 12, dia: 31, opciones: { anioDesdeMarzo: true, sistema: 'sideral' } }
  ];
  v.dias = dias.map(function (d) {
    var p = E.posicionesDeUnaFecha(d.anio, d.mes, d.dia, d.calendario, d.opciones);
    var signos = {};
    var longitudes = {};
    E.CUERPOS.forEach(function (c) { signos[c] = p.signos[c]; longitudes[c] = redondear(p.cuerpos[c].longitud); });
    return {
      calendario: d.calendario, anio: d.anio, mes: d.mes, dia: d.dia, opciones: d.opciones, preciso: p.preciso,
      signos: signos, longitudes: longitudes, fase: p.luna.fase, fecha_calculada: p.fecha_calculada
    };
  });

  // Estilo antiguo: el año moderno y la doble fecha.
  v.estilo_antiguo = [[1731, 2, 1], [1731, 3, 24], [1731, 3, 25], [1731, 12, 31], [1699, 1, 1], [1704, 1, 1], [1, 1, 1], [1750, 3, 24], [1750, 3, 25]].map(function (f) {
    return { anio: f[0], mes: f[1], dia: f[2], anio_moderno: E.anioDeEstiloAntiguo(f[0], f[1], f[2]), doble_fecha: E.dobleFecha(f[0], f[1], f[2]) };
  });

  // Estilo antiguo con lo que no tiene sentido: tiene que lanzar (año antes del 1, mes o día fuera de rango).
  v.estilo_antiguo_invalidos = [[0, 2, 1], [-44, 3, 15], [1731, 0, 1], [1731, 13, 1], [1731, 2, 0], [1731, 2, 32]].map(function (f) {
    [E.anioDeEstiloAntiguo, E.dobleFecha].forEach(function (fn) {
      var lanzo = false;
      try { fn(f[0], f[1], f[2]); } catch (e) { lanzo = true; }
      if (!lanzo) throw new Error('el estilo antiguo ' + f.join('-') + ' no lanzó');
    });
    return { anio: f[0], mes: f[1], dia: f[2] };
  });

  // Incertidumbre declarada por cuerpo y tramo (justo en cada límite de tramo y a ambos lados).
  v.incertidumbres = [];
  [-3000, -1001, -1000, 0, 1799, 1800, 2000, 2049, 2050, 2500, 3000].forEach(function (anio) {
    var jd = E.diaJuliano(anio, 6, 1, 'gregoriano');
    E.CUERPOS.forEach(function (c) { v.incertidumbres.push({ anio: anio, cuerpo: c, grados: E.incertidumbre(c, jd) }); });
  });

  return v;
}

var modelo = JSON.parse(fs.readFileSync(path.join(RAIZ, 'datos', 'modelo.json'), 'utf8'));
var textoDatos = textoDeDatos(modelo);

// efemerides.js lee js/datos.js del disco: se escribe antes de cargarlo (con --comprobar, se compara aparte).
var datosEnDisco = fs.existsSync(ARCHIVOS.datos) ? fs.readFileSync(ARCHIVOS.datos, 'utf8') : null;
if (!comprobar && datosEnDisco !== textoDatos) fs.writeFileSync(ARCHIVOS.datos, textoDatos);

var Efemerides = require(path.join(RAIZ, 'js', 'efemerides.js'));
var textoVectores = JSON.stringify(vectoresDe(Efemerides), null, 1) + '\n';

var fallos = [];
if (comprobar) {
  if (datosEnDisco !== textoDatos) fallos.push('js/datos.js no está al día con datos/modelo.json');
  var vectoresEnDisco = fs.existsSync(ARCHIVOS.vectores) ? fs.readFileSync(ARCHIVOS.vectores, 'utf8') : null;
  if (vectoresEnDisco !== textoVectores) fallos.push('datos/vectores.json no está al día con js/efemerides.js');
  if (fallos.length) {
    console.error(fallos.join('\n') + '\nCorre «node generar.js» y sube lo que cambie.');
    process.exit(1);
  }
  console.log('js/datos.js y datos/vectores.json al día.');
} else {
  fs.writeFileSync(ARCHIVOS.vectores, textoVectores);
  console.log('Escritos js/datos.js y datos/vectores.json.');
}
