// Datos del generador, constantes, referencias al DOM y estado del editor.
"use strict";
var ESC = 2;
// Datos del generador (franja, tonos, paletas legibles, límites, catálogo): datos/generados/editor-datos.js,
// que escribe generator/bin/editor_datos.py y define window.DATOS_EDITOR.
var D = window.DATOS_EDITOR;
if (!D) { document.body.innerHTML = '<p style="padding:2rem;font:16px sans-serif">Faltan los datos del editor: '
  + 'abre esta página desde <code>marcalibros_b/editor/</code> con <code>datos/generados/editor-datos.js</code> en su sitio, '
  + 'o usa la copia de <code>python generator/bin/editor_datos.py --empaquetar</code>.</p>'; throw new Error("Faltan los datos del editor"); }
var W = D.ancho, H = D.alto;
var FRANJA = D.franja;
var MIN_CONTRASTE = D.minContraste, VELOS = D.velos, TONOS = D.tonos;
var MAX_BYTES = D.maxBytes, MAX_PIXELES = D.maxPixeles, MAX_LADO = D.maxLado, LADO_GUARDADO = D.ladoGuardado;
var MIN_ANCHO = D.minAncho, MIN_ALTO = D.minAlto;
var PALETAS = D.paletas;

var $ = function (id) { return document.getElementById(id); };
var lienzo = $("lienzo"), ctx = lienzo.getContext("2d");
var mini = $("mini"), mctx = mini.getContext("2d");
var CAT = D.catalogo, PALETAS_TODAS = Object.assign({}, D.paletasCatalogo, PALETAS);
var estado = { fondo: "generado", paleta: "atardecer", arq: "colinas", motivo: "luna", semilla: 7, pieza: null,
               img: null, zoom: 1, px: 0.5, py: 0.5, uid: azarHex(32) };
var ultimo = { tono: "claro", contraste: 0, velo: 0, error: "", recorte: null, errorImagen: "" };

function azarHex(n) { var a = new Uint8Array(n / 2); (window.crypto || {}).getRandomValues ? crypto.getRandomValues(a) : a.forEach(function (_, i) { a[i] = Math.random() * 256; });
  return Array.prototype.map.call(a, function (b) { return ("0" + b.toString(16)).slice(-2); }).join(""); }
function rng(seed) { var t = seed >>> 0; return function () { t += 0x6D2B79F5; var r = Math.imul(t ^ (t >>> 15), 1 | t); r ^= r + Math.imul(r ^ (r >>> 7), 61 | r); return ((r ^ (r >>> 14)) >>> 0) / 4294967296; }; }
function muestra(p) { return "linear-gradient(" + p.a + "," + p.b + " 62%," + p.c + " 62%)"; }  // una paleta como fondo CSS: cielo y suelo
