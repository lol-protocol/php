// Dibujo: las figuras que comparten los tres tipos de fondo.
"use strict";
function rellenar(c, color) { c.fillStyle = color; c.fillRect(0, 0, W, H); }
function sinFondo(c) { rellenar(c, "#888"); }  // mientras no hay plantilla elegida ni imagen
function circulo(c, x, y, radio, color) { c.beginPath(); c.arc(x, y, radio, 0, 2 * Math.PI); c.fillStyle = color; c.fill(); }
// Degradado vertical de toda la tira; `paradas`: [[posición, color]…] intermedias.
function cielo(c, arriba, abajo, paradas) {
  var g = c.createLinearGradient(0, 0, 0, H);
  g.addColorStop(0, arriba); (paradas || []).forEach(function (p) { g.addColorStop(p[0], p[1]); }); g.addColorStop(1, abajo);
  rellenar(c, g);
}
