// Editor: render.
"use strict";
function render() {
  ctx.setTransform(ESC, 0, 0, ESC, 0, 0);
  ultimo.aproximada = false;
  if (estado.fondo === "imagen") pintarImagen(ctx); else if (estado.fondo === "plantilla") pintarPlantilla(ctx); else pintarGenerado(ctx);
  var frase = $("frase").value.trim(), autor = $("autor").value.trim();
  ultimo.error = ""; ultimo.velo = 0; ultimo.contraste = 0;
  if (frase) {
    var d = disponerTexto(ctx, frase, autor);
    if (d.alto > FRANJA.y1 - FRANJA.y0) ultimo.error = "La frase es demasiado larga para el marcalibros.";
    else if (!(estado.fondo === "imagen" && !estado.img) && !(estado.fondo === "plantilla" && !estado.pieza)) {
      var caja = ctx.getImageData(FRANJA.x0 * ESC, FRANJA.y0 * ESC, (FRANJA.x1 - FRANJA.x0) * ESC, (FRANJA.y1 - FRANJA.y0) * ESC).data;
      var pedido = $("tono").value, orden = pedido === "auto" ? ["claro", "oscuro"] : [pedido, pedido === "claro" ? "oscuro" : "claro"], hallado = null;
      if (pedido === "auto") orden.sort(function (a, b) { return contrasteTono(caja, b) - contrasteTono(caja, a); });
      outer: for (var i = 0; i < orden.length; i++) {
        var t = orden[i], r0 = contrasteTono(caja, t);
        if (r0 >= MIN_CONTRASTE) { hallado = { t: t, r: r0, v: 0 }; break; }
        var contrario = TONOS[t === "claro" ? "oscuro" : "claro"];
        for (var k = 0; k < VELOS.length; k++) { var rr = contrasteTono(mezclar(caja, contrario, VELOS[k]), t); if (rr >= MIN_CONTRASTE) { hallado = { t: t, r: rr, v: VELOS[k] }; break outer; } }
      }
      if (!hallado) ultimo.error = "El texto no se puede leer sobre este fondo. Prueba con otra imagen, otra paleta o sin texto.";
      else {
        if (hallado.v) { ctx.fillStyle = TONOS[hallado.t === "claro" ? "oscuro" : "claro"]; ctx.globalAlpha = hallado.v; ctx.fillRect(FRANJA.x0, FRANJA.y0, FRANJA.x1 - FRANJA.x0, FRANJA.y1 - FRANJA.y0); ctx.globalAlpha = 1; }
        dibujarTexto(ctx, d, TONOS[hallado.t]); ultimo.tono = hallado.t; ultimo.contraste = hallado.r; ultimo.velo = hallado.v;
      }
    }
  }
  mctx.imageSmoothingQuality = "high"; mctx.clearRect(0, 0, 50, 350); mctx.drawImage(lienzo, 0, 0, 50, 350);
  ultimo.recorte = estado.fondo === "imagen" && estado.img ? recorteDe(estado.img.bitmap) : null;
  salida();
}
