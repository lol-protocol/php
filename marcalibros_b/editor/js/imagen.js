// Fondo «tu imagen»: recorte 1:7 con zoom y posición.
"use strict";
// La imagen como la guarda el servidor (reducida a LADO_GUARDADO). Hacia abajo: Pillow puede redondear un píxel menos.
function guardada(img) {
  var escala = Math.min(1, LADO_GUARDADO / Math.max(img.width, img.height));
  return { escala: escala, ancho: Math.floor(img.width * escala), alto: Math.floor(img.height * escala) };
}
function anchoMaximo(img) { var g = guardada(img); return Math.min(g.ancho, Math.floor(g.alto / 7)); }
// El recorte de la receta, en píxeles de la imagen guardada, y su `fuente` en la original: la vista previa dibuja
// justo lo que dirá la receta, también cuando el zoom pide menos del ancho mínimo.
function recorteDe(img) {
  var g = guardada(img), maximo = anchoMaximo(img), pedido = Math.round(Math.min(img.width, img.height / 7) / estado.zoom * g.escala);
  var ancho = Math.max(MIN_ANCHO, Math.min(maximo, pedido)), alto = ancho * 7;
  var x = Math.round((g.ancho - ancho) * estado.px), y = Math.round((g.alto - alto) * estado.py);
  return { x: x, y: y, ancho: ancho, alto: alto, fuente: [x, y, ancho, alto].map(function (v) { return v / g.escala; }) };
}
function pintarImagen(c) {
  c.fillStyle = "#888"; c.fillRect(0, 0, W, H);
  if (!estado.img) return;
  var r = recorteDe(estado.img.bitmap); c.drawImage(estado.img.bitmap, r.fuente[0], r.fuente[1], r.fuente[2], r.fuente[3], 0, 0, W, H);
}
