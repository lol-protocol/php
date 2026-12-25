// Render: fondo elegido, texto con el tono y el velo que se leen, y la miniatura.
"use strict";
function hayFondo() { return estado.fondo === "imagen" ? !!estado.img : estado.fondo !== "plantilla" || !!estado.pieza; }
// Pinta el texto sobre el fondo ya dibujado y devuelve el error, si lo hay («» si no).
function pintarTexto(c, escrito) {
  var f = franjaActual(), ancho = f.x1 - f.x0, alto = f.y1 - f.y0, faltan = sinGlifo(escrito.frase + escrito.autor);
  if (faltan.length) return "La fuente no tiene estos caracteres: " + faltan.join(" ");
  var d = disponerTexto(c, escrito.frase, escrito.autor);
  if (d.alto > alto) return "La frase es demasiado larga para el marcalibros.";
  if (d.ancho > ancho) return "Hay una palabra demasiado larga para el ancho del marcalibros.";
  if (!hayFondo()) return "";
  var caja = c.getImageData(f.x0 * ESC, f.y0 * ESC, ancho * ESC, alto * ESC).data, legible = tonoLegible(caja, $("tono").value);
  if (!legible) return "El texto no se puede leer sobre este fondo. Prueba con otra imagen, otra paleta o sin texto.";
  if (legible.v) { c.fillStyle = TONOS[contrario(legible.t)]; c.globalAlpha = legible.v; c.fillRect(f.x0, f.y0, ancho, alto); c.globalAlpha = 1; }
  dibujarTexto(c, d, TONOS[legible.t], f);
  ultimo.tono = legible.t; ultimo.contraste = legible.r; ultimo.velo = legible.v;
  return "";
}
function render() {
  ctx.setTransform(ESC, 0, 0, ESC, 0, 0);
  ultimo.aproximada = false; ultimo.velo = 0; ultimo.contraste = 0;
  if (estado.fondo === "imagen") pintarImagen(ctx); else if (estado.fondo === "plantilla") pintarPlantilla(ctx); else pintarGenerado(ctx);
  var escrito = textoEscrito();
  ultimo.error = escrito.frase ? pintarTexto(ctx, escrito) : "";
  mctx.imageSmoothingQuality = "high"; mctx.clearRect(0, 0, mini.width, mini.height); mctx.drawImage(lienzo, 0, 0, mini.width, mini.height);
  ultimo.recorte = estado.fondo === "imagen" && estado.img ? recorteDe(estado.img.bitmap) : null;
  salida();
}
