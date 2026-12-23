// Fondo «paisaje generado»: la vista aproximada (cielo, sol o luna, colinas o picos y motivo).
"use strict";
function colinas(r, base, amp, paso) {
  var f = [0, 1, 2].map(function () { return [r() * 0.8 + 0.8, r() * 6.28, r() * 0.65 + 0.35]; }), s = f.reduce(function (a, q) { return a + q[2]; }, 0), pts = [];
  for (var x = 0; x <= W + paso; x += paso) { var t = x / W, y = base - amp * f.reduce(function (a, q) { return a + q[2] * (0.5 + 0.5 * Math.sin(2 * Math.PI * q[0] * t + q[1])); }, 0) / s; pts.push([x, y]); }
  return pts;
}
function picos(r, base, amp) { var pts = [], x = 0; while (x <= W + 20) { pts.push([x, base - amp * (0.25 + 0.75 * r())]); x += 14 + r() * 22; if (pts.length % 2 === 0) pts.push([x - 6, base - amp * 0.1]); } return pts; }
function poli(c, pts, color) { c.beginPath(); c.moveTo(pts[0][0], pts[0][1]); pts.forEach(function (p) { c.lineTo(p[0], p[1]); }); c.lineTo(W + 20, H); c.lineTo(-20, H); c.closePath(); c.fillStyle = color; c.fill(); }
function yEn(pts, x) { var m = pts[0]; pts.forEach(function (p) { if (Math.abs(p[0] - x) < Math.abs(m[0] - x)) m = p; }); return m[1]; }

// `paisaje`: {paleta, arq, motivo, semilla}; por defecto, lo elegido en los controles.
function pintarGenerado(c, paisaje) {
  paisaje = paisaje || estado;
  var p = PALETAS_TODAS[paisaje.paleta], r = rng(paisaje.semilla * 7919 + 13);
  var cielo = c.createLinearGradient(0, 0, 0, H);
  if (r() < 0.4) { cielo.addColorStop(0, p.b); cielo.addColorStop(1, p.a); } else { cielo.addColorStop(0, p.a); cielo.addColorStop(1, p.b); }
  c.fillStyle = cielo; c.fillRect(0, 0, W, H);
  var luna = paisaje.motivo === "luna", cx = (0.3 + r() * 0.4) * W, cy = (luna ? 0.12 + r() * 0.1 : 0.08 + r() * 0.16) * H, rad = luna ? 46 : 20 + r() * 10;
  c.beginPath(); c.arc(cx, cy, rad, 0, 6.2832); c.fillStyle = p.s; c.fill();
  var lejos, cerca;
  if (paisaje.arq === "montanas") { lejos = picos(r, 0.74 * H, 150); cerca = picos(r, 0.88 * H, 90); }
  else if (paisaje.arq === "llanura") { lejos = colinas(r, 0.8 * H, 14, 10); cerca = colinas(r, 0.9 * H, 10, 10); }
  else { lejos = colinas(r, 0.76 * H, 120, 8); cerca = colinas(r, 0.86 * H, 100, 8); }
  poli(c, lejos, p.l);
  var mx = (0.3 + r() * 0.4) * W, my = yEn(lejos, mx) + 2;
  if (paisaje.motivo === "cipres") for (var k = -1; k <= 1; k++) cipres(c, mx + k * 16, my + (k % 2 ? 4 : 0), 100 + r() * 50, p.f);
  if (paisaje.motivo === "arbol") arbol(c, mx, my, 110, p.f);
  poli(c, cerca, p.c);
}
function cipres(c, x, y, h, col) { var w = h * 0.16; c.beginPath(); c.moveTo(x, y - h); c.quadraticCurveTo(x + w, y - h * 0.4, x + w * 0.7, y); c.lineTo(x - w * 0.7, y); c.quadraticCurveTo(x - w, y - h * 0.4, x, y - h); c.fillStyle = col; c.fill(); }
function arbol(c, x, y, h, col) { c.fillStyle = col; c.fillRect(x - 2, y - h * 0.4, 4, h * 0.4); c.beginPath(); c.arc(x, y - h * 0.6, h * 0.3, 0, 6.2832); c.fill(); }
