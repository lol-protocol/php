// Editor: texto.
"use strict";
function partir(c, texto, ancho) { var lineas = [], act = ""; texto.split(/\s+/).filter(Boolean).forEach(function (w) { var t = act ? act + " " + w : w; if (act && c.measureText(t).width > ancho) { lineas.push(act); act = w; } else act = t; }); if (act) lineas.push(act); return lineas; }
function disponerTexto(c, frase, autor) {
  var ancho = FRANJA.x1 - FRANJA.x0 - 20, tam = 15, tamA = 11, il = 1.32;
  c.font = "italic 400 " + tam + "px 'Crimson Pro', Georgia, serif"; var ls = partir(c, frase, ancho);
  c.font = "italic 400 " + tamA + "px 'Crimson Pro', Georgia, serif"; var as = autor ? partir(c, "— " + autor, ancho) : [];
  var alto = ls.length * tam * il + (as.length ? 10 + as.length * tamA * il : 0);
  return { ls: ls, as: as, tam: tam, tamA: tamA, il: il, alto: alto };
}
function dibujarTexto(c, d, color) {
  var y = FRANJA.y0 + ((FRANJA.y1 - FRANJA.y0) - d.alto) / 2 + d.tam, cx = (FRANJA.x0 + FRANJA.x1) / 2;
  c.fillStyle = color; c.textAlign = "center";
  c.font = "italic 400 " + d.tam + "px 'Crimson Pro', Georgia, serif"; d.ls.forEach(function (l) { c.fillText(l, cx, y); y += d.tam * d.il; });
  if (d.as.length) { y += 10; c.font = "italic 400 " + d.tamA + "px 'Crimson Pro', Georgia, serif"; d.as.forEach(function (l) { c.fillText(l, cx, y); y += d.tamA * d.il; }); }
  c.textAlign = "start";
}
