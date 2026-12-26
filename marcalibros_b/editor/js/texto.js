// Texto: lo escrito, si se puede escribir con la fuente del servidor, partirlo en líneas y dibujarlo centrado en la franja.
"use strict";
var RANGOS = D.caracteres.split(",").map(function (r) { return r.split("-").map(function (h) { return parseInt(h, 16); }); });
function textoEscrito() { return { frase: $("frase").value.trim().normalize("NFC"), autor: $("autor").value.trim().normalize("NFC") }; }
// Los caracteres que la fuente no tiene (un emoji, otra escritura): el servidor rechaza la receta.
function sinGlifo(texto) {
  return Array.from(new Set(texto)).filter(function (ch) {
    var n = ch.codePointAt(0); return !/\s/.test(ch) && !RANGOS.some(function (r) { return n >= r[0] && n <= r[1]; });
  });
}
function fuente(tam) { return "italic 400 " + tam + "px 'Crimson Pro', Georgia, serif"; }
function partir(c, texto, ancho) { var lineas = [], act = ""; texto.split(/\s+/).filter(Boolean).forEach(function (w) { var t = act ? act + " " + w : w; if (act && c.measureText(t).width > ancho) { lineas.push(act); act = w; } else act = t; }); if (act) lineas.push(act); return lineas; }
function medir(c, tam, lineas) { c.font = fuente(tam); return lineas.reduce(function (m, l) { return Math.max(m, c.measureText(l).width); }, 0); }
function disponerTexto(c, frase, autor) {
  var ancho = FRANJA.x1 - FRANJA.x0 - 20, tam = 15, tamA = 11, il = 1.32;
  c.font = fuente(tam); var ls = partir(c, frase, ancho);
  c.font = fuente(tamA); var as = autor ? partir(c, "— " + autor, ancho) : [];
  var alto = ls.length * tam * il + (as.length ? 10 + as.length * tamA * il : 0);
  return { ls: ls, as: as, tam: tam, tamA: tamA, il: il, alto: alto, ancho: Math.max(medir(c, tam, ls), medir(c, tamA, as)) };
}
function dibujarTexto(c, d, color, franja) {
  var y = franja.y0 + ((franja.y1 - franja.y0) - d.alto) / 2 + d.tam, cx = (franja.x0 + franja.x1) / 2;
  c.fillStyle = color; c.textAlign = "center";
  c.font = fuente(d.tam); d.ls.forEach(function (l) { c.fillText(l, cx, y); y += d.tam * d.il; });
  if (d.as.length) { y += 10; c.font = fuente(d.tamA); d.as.forEach(function (l) { c.fillText(l, cx, y); y += d.tamA * d.il; }); }
  c.textAlign = "start";
}
