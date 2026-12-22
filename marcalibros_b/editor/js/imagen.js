// Fondo «tu imagen»: recorte 1:7 con zoom y posición.
"use strict";
function recorteDe(img) {
  var iw = img.width, ih = img.height, cw = Math.min(iw, ih / 7) / estado.zoom, ch = cw * 7;
  var x = (iw - cw) * estado.px, y = (ih - ch) * estado.py;
  var s = Math.min(1, LADO_GUARDADO / Math.max(iw, ih));
  var ancho = Math.max(50, Math.round(cw * s)), alto = ancho * 7;
  var gx = Math.max(0, Math.min(Math.round(x * s), Math.round(iw * s) - ancho)), gy = Math.max(0, Math.min(Math.round(y * s), Math.round(ih * s) - alto));
  return { x: gx, y: gy, ancho: ancho, alto: alto, fuente: [x, y, cw, ch] };
}
function pintarImagen(c) {
  c.fillStyle = "#888"; c.fillRect(0, 0, W, H);
  if (!estado.img) return;
  var r = recorteDe(estado.img.bitmap); c.drawImage(estado.img.bitmap, r.fuente[0], r.fuente[1], r.fuente[2], r.fuente[3], 0, 0, W, H);
}
