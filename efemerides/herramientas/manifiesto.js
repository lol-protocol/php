#!/usr/bin/env node
/*
 * @deprecated Desde diciembre de 2026: el repositorio tiene una herramienta común, `.github/scripts/manifiesto.py`
 * (#815), que escribe el manifiesto.tsv de cualquier carpeta de proyecto con otras columnas. Este script escribía el
 * formato anterior de efemerides/ (15 columnas) y ya no se usa ni se corre en la CI; **no lo corras: sobrescribiría
 * el manifiesto.tsv actual con el formato viejo y fallaría al leerlo.** Se conserva como referencia, como pide el
 * repo con el código sin uso.
 *
 * Mantenía manifiesto.tsv, la lista de cada archivo del módulo: qué hace, su lenguaje, cuántas líneas tiene, su calidad…
 *
 * Hay dos clases de columnas:
 *   - MEDIDAS (las calcula este script y no se editan a mano): lenguaje, loc, loc_codigo, lineas_comentario, tiene_comentarios.
 *   - ESCRITAS A MANO (juicio de quien mantiene el módulo; el script las conserva): emoji, tipo, que_hace, version_compatible,
 *     datos_en_duro, generado, cubierto_por, calidad, nota_calidad.
 * Un archivo nuevo entra con «PENDIENTE» en las columnas a mano, y --comprobar falla mientras quede alguna.
 *
 * Uso, desde esta carpeta o desde cualquier otra (las rutas son relativas al módulo):
 *   node herramientas/manifiesto.js              actualiza las columnas medidas, agrega los archivos nuevos y quita los que ya no existen
 *   node herramientas/manifiesto.js --comprobar  no escribe: sale con 1 si falta un archivo, sobra una fila, una medida está vieja o queda un PENDIENTE
 *                                                (con 2 si el argumento no se conoce)
 *
 * «loc» son las líneas del archivo; «lineas_comentario», las que son solo comentario (no cuenta el comentario al final de una línea de código);
 * «loc_codigo», las que no están en blanco ni son solo comentario. JSON, Markdown y TSV no llevan comentarios: tiene_comentarios es «n/a».
 */
'use strict';

var fs = require('fs');
var path = require('path');

var RAIZ = path.join(__dirname, '..');
var SALIDA = path.join(RAIZ, 'manifiesto.tsv');
/** Archivos del módulo que viven fuera de su carpeta (su workflow de CI), con la ruta relativa al módulo. */
var EXTRAS = ['../.github/workflows/pruebas-efemerides.yml'];
var IGNORAR = ['node_modules', '.git', '__pycache__'];

var COLUMNAS = ['archivo', 'emoji', 'tipo', 'que_hace', 'lenguaje', 'version_compatible', 'loc', 'loc_codigo', 'lineas_comentario',
  'tiene_comentarios', 'datos_en_duro', 'generado', 'cubierto_por', 'calidad', 'nota_calidad'];
var MEDIDAS = ['lenguaje', 'loc', 'loc_codigo', 'lineas_comentario', 'tiene_comentarios'];
var A_MANO = COLUMNAS.filter(function (c) { return c !== 'archivo' && MEDIDAS.indexOf(c) === -1; });

var args = process.argv.slice(2);
var comprobar = args.indexOf('--comprobar') !== -1;
var desconocidos = args.filter(function (a) { return a !== '--comprobar'; });
if (desconocidos.length) {
  console.error('Argumento desconocido: ' + desconocidos.join(' ') + '\nUso: node herramientas/manifiesto.js [--comprobar]');
  process.exit(2);
}

var LENGUAJES = {
  '.js': ['JavaScript', 'js'], '.php': ['PHP', 'php'], '.py': ['Python', 'py'], '.html': ['HTML', 'html'],
  '.json': ['JSON', null], '.md': ['Markdown', null], '.tsv': ['TSV', null], '.yml': ['YAML', 'yml']
};

function lenguajeDe(archivo) {
  var e = LENGUAJES[path.extname(archivo)];
  return e ? e : ['otro', null];
}

/** Cuenta líneas totales, de código y solo-comentario, según el lenguaje. */
function medir(texto, familia) {
  var lineas = texto.split('\n');
  if (lineas.length && lineas[lineas.length - 1] === '') lineas.pop();
  var comentario = 0;
  var codigo = 0;
  var enBloque = false;      // /* ... */ en js, php, css y html
  var enHtml = false;        // <!-- ... -->
  var enDocstring = false;   // """ ... """ en python
  lineas.forEach(function (linea) {
    var t = linea.trim();
    if (t === '') return;
    var esComentario = false;
    if (familia === 'py') {
      if (enDocstring) {
        esComentario = true;
        if (t.indexOf('"""') !== -1) enDocstring = false;
      } else if (t.indexOf('"""') === 0) {
        esComentario = true;
        var resto = t.slice(3);
        if (resto.indexOf('"""') === -1) enDocstring = true;
      } else if (t[0] === '#') {
        esComentario = true;
      }
    } else if (familia === 'yml') {
      esComentario = t[0] === '#';
    } else if (familia === 'js' || familia === 'php' || familia === 'html') {
      if (enBloque) {
        esComentario = true;
        if (t.indexOf('*/') !== -1) enBloque = false;
      } else if (enHtml) {
        esComentario = true;
        if (t.indexOf('-->') !== -1) enHtml = false;
      } else if (t.indexOf('/*') === 0) {
        esComentario = true;
        if (t.indexOf('*/', 2) === -1) enBloque = true;
      } else if (t.indexOf('//') === 0 || (familia === 'php' && t[0] === '#')) {
        esComentario = true;
      } else if (familia === 'html' && t.indexOf('<!--') === 0) {
        esComentario = true;
        if (t.indexOf('-->') === -1) enHtml = true;
      }
    }
    if (esComentario) comentario++; else codigo++;
  });
  return { loc: lineas.length, loc_codigo: codigo, lineas_comentario: comentario };
}

function listarArchivos() {
  var salida = [];
  (function recorrer(dir) {
    fs.readdirSync(dir, { withFileTypes: true }).forEach(function (e) {
      if (IGNORAR.indexOf(e.name) !== -1) return;
      var ruta = path.join(dir, e.name);
      if (e.isDirectory()) recorrer(ruta);
      else salida.push(path.relative(RAIZ, ruta).split(path.sep).join('/'));
    });
  }(RAIZ));
  EXTRAS.forEach(function (x) { salida.push(x); });
  return salida.sort();
}

function medidasDe(archivo) {
  var ruta = path.join(RAIZ, archivo);
  var l = lenguajeDe(archivo);
  var m = medir(fs.readFileSync(ruta, 'utf8'), l[1]);
  return {
    lenguaje: l[0],
    loc: String(m.loc),
    loc_codigo: String(m.loc_codigo),
    lineas_comentario: String(m.lineas_comentario),
    tiene_comentarios: l[1] === null ? 'n/a' : (m.lineas_comentario > 0 ? 'sí' : 'no')
  };
}

function leerManifiesto() {
  if (!fs.existsSync(SALIDA)) return {};
  var filas = fs.readFileSync(SALIDA, 'utf8').split('\n').filter(function (l) { return l !== ''; });
  var cabecera = filas.shift().split('\t');
  if (cabecera.join('\t') !== COLUMNAS.join('\t')) {
    throw new Error('manifiesto.tsv tiene otras columnas que las que espera herramientas/manifiesto.js:\n  ' + cabecera.join(' | '));
  }
  var out = {};
  filas.forEach(function (f, i) {
    var celdas = f.split('\t');
    if (celdas.length !== COLUMNAS.length) throw new Error('manifiesto.tsv, fila ' + (i + 2) + ': ' + celdas.length + ' columnas en vez de ' + COLUMNAS.length);
    var fila = {};
    COLUMNAS.forEach(function (c, j) { fila[c] = celdas[j]; });
    out[fila.archivo] = fila;
  });
  return out;
}

function validarCelda(valor, columna, archivo) {
  if (/[\t\n\r]/.test(valor)) throw new Error(archivo + ': la columna ' + columna + ' no puede llevar tabuladores ni saltos de línea');
}

var existentes = leerManifiesto();
var archivos = listarArchivos();
var problemas = [];
var filas = archivos.map(function (archivo) {
  var vieja = existentes[archivo];
  var fila = { archivo: archivo };
  A_MANO.forEach(function (c) { fila[c] = vieja ? vieja[c] : 'PENDIENTE'; });
  var m = medidasDe(archivo);
  MEDIDAS.forEach(function (c) {
    if (vieja && vieja[c] !== m[c]) problemas.push(archivo + ': ' + c + ' dice «' + vieja[c] + '» y se mide «' + m[c] + '»');
    fila[c] = m[c];
  });
  if (!vieja) problemas.push(archivo + ': no está en manifiesto.tsv');
  A_MANO.forEach(function (c) {
    if (fila[c] === 'PENDIENTE' || fila[c].trim() === '') problemas.push(archivo + ': falta escribir ' + c);
    validarCelda(fila[c], c, archivo);
  });
  return fila;
});
Object.keys(existentes).forEach(function (a) {
  if (archivos.indexOf(a) === -1) problemas.push(a + ': está en manifiesto.tsv pero el archivo no existe');
});

var texto = COLUMNAS.join('\t') + '\n' + filas.map(function (f) {
  return COLUMNAS.map(function (c) { return f[c]; }).join('\t');
}).join('\n') + '\n';

if (comprobar) {
  var enDisco = fs.existsSync(SALIDA) ? fs.readFileSync(SALIDA, 'utf8') : null;
  if (enDisco !== null && enDisco !== texto && problemas.length === 0) problemas.push('manifiesto.tsv no está en el orden ni el formato que genera el script');
  if (problemas.length) {
    console.error('manifiesto.tsv no está al día:\n  ' + problemas.join('\n  ') + '\nCorre «node herramientas/manifiesto.js», completa lo que diga PENDIENTE y sube lo que cambie.');
    process.exit(1);
  }
  console.log('manifiesto.tsv al día (' + filas.length + ' archivos).');
} else {
  fs.writeFileSync(SALIDA, texto);
  var pendientes = problemas.filter(function (p) { return /falta escribir/.test(p); }).length;
  console.log('Escrito manifiesto.tsv: ' + filas.length + ' archivos' + (pendientes ? ', ' + pendientes + ' celdas PENDIENTE por completar a mano.' : '.'));
}
