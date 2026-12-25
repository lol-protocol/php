// Color: luminancia, contraste WCAG del texto y mezcla del velo.
"use strict";
function lum(r, g, b) { function f(v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); } return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b); }
function contrario(tono) { return tono === "claro" ? "oscuro" : "claro"; }
function hex(h) { return [1, 3, 5].map(function (i) { return parseInt(h.slice(i, i + 2), 16); }); }
function contrasteTono(datos, tono) { // percentil 10 del contraste, como qa/legibilidad.py
  var t = hex(TONOS[tono]), lt = lum(t[0], t[1], t[2]), r = [];
  for (var i = 0; i < datos.length; i += 16) { var l = lum(datos[i], datos[i + 1], datos[i + 2]); var hi = Math.max(l, lt), lo = Math.min(l, lt); r.push((hi + 0.05) / (lo + 0.05)); }
  r.sort(function (a, b) { return a - b; }); return r[Math.floor(r.length * 0.1)];
}
function mezclar(datos, color, op) { var c = hex(color), out = new Uint8ClampedArray(datos.length);
  for (var i = 0; i < datos.length; i += 4) { for (var k = 0; k < 3; k++) out[i + k] = datos[i + k] * (1 - op) + c[k] * op; out[i + 3] = 255; } return out; }
// {t: tono, r: contraste, v: velo} que se lee sobre los píxeles de `caja`, o null: el mismo orden que tono_legible() del servidor.
function tonoLegible(caja, pedido) {
  var orden = pedido === "auto" ? ["claro", "oscuro"] : [pedido, contrario(pedido)], pruebas = [0].concat(VELOS);
  if (pedido === "auto") orden.sort(function (a, b) { return contrasteTono(caja, b) - contrasteTono(caja, a); });
  for (var i = 0; i < orden.length; i++) for (var k = 0; k < pruebas.length; k++) {
    var t = orden[i], v = pruebas[k], r = contrasteTono(v ? mezclar(caja, TONOS[contrario(t)], v) : caja, t);
    if (r >= MIN_CONTRASTE) return { t: t, r: r, v: v };
  }
  return null;
}
