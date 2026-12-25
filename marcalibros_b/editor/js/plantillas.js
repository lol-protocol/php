// Fondo «plantilla del catálogo»: sprites, escenas en vectores y su pintado.
"use strict";
var ARQ_APROX = { colinas: "colinas", montanas: "montanas", llanura: "llanura", marina: "llanura", bosque: "colinas" };
var MOTIVO_APROX = { luna: 1, cipres: 1, arbol: 1 };
var sprites = {}, escenas = {}, posiciones = {}, contadores = {};
CAT.piezas.forEach(function (p) { var m = CAT.autores[p[1]].m; posiciones[p[0]] = [m, contadores[m] = (contadores[m] === undefined ? 0 : contadores[m] + 1)]; });
function sprite(mov) {
  if (!sprites[mov]) {
    var img = new Image(); sprites[mov] = { img: img, ok: false, canvas: null };
    img.onload = function () {
      // se copia a un lienzo propio: si la imagen viene de otro origen (página abierta como archivo) el lienzo queda
      // «manchado» y no se puede leer; entonces no se pinta en el principal y se usa la vista aproximada
      var cv = document.createElement("canvas"); cv.width = img.width; cv.height = img.height; var cx = cv.getContext("2d"); cx.drawImage(img, 0, 0);
      try { cx.getImageData(0, 0, 1, 1); sprites[mov].canvas = cv; sprites[mov].ok = true; } catch (e) { sprites[mov].ok = false; }
      render(); listarPiezas();
    };
    img.onerror = function () { sprites[mov].ok = false; };
    img.src = "plantillas/" + mov + ".jpg";
  }
  return sprites[mov];
}
// Escenas en vectores (plantillas/<movimiento>.json): la vista exacta y nítida del fondo. Se piden la primera vez que hacen falta.
function escenasDe(mov) {
  if (escenas[mov] === undefined) {
    escenas[mov] = null;
    fetch("plantillas/" + mov + ".json").then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (j) { escenas[mov] = j; render(); }, function () { escenas[mov] = false; });
  }
  return escenas[mov] || null;
}
function pintarEscena(c, esc) {
  esc.forEach(function (p) {
    var t = p[0];
    if (t === "g") cielo(c, p[1], p[2], p[3]);
    else if (t === "c") circulo(c, p[1], p[2], p[3], p[4]);
    else if (t === "p") { var v = p[2]; c.beginPath(); c.moveTo(v[0], v[1]); for (var i = 2; i < v.length; i += 2) c.lineTo(v[i], v[i + 1]); c.closePath(); c.fillStyle = p[1]; c.fill("evenodd"); }
    else if (t === "v") { c.globalAlpha = p[6]; c.fillStyle = p[5]; c.fillRect(p[1], p[2], p[3] - p[1], p[4] - p[2]); c.globalAlpha = 1; }
  });
}
function hashId(t) { var h = 2166136261; for (var i = 0; i < t.length; i++) { h ^= t.charCodeAt(i); h = Math.imul(h, 16777619); } return (h >>> 0) % 100000; }
function datosPieza(id) { for (var i = 0; i < CAT.piezas.length; i++) if (CAT.piezas[i][0] === id) return CAT.piezas[i]; return null; }
function pintarPlantilla(c) {
  var d = estado.pieza && datosPieza(estado.pieza);
  if (!d) { sinFondo(c); return; }
  var pos = posiciones[d[0]], sp = sprite(pos[0]), cw = D.sprites.celda[0], ch = D.sprites.celda[1], k = D.sprites.columnas, ve = escenasDe(pos[0]);
  if (ve) pintarEscena(c, ve[pos[1]]);
  else if (sp.ok) { c.drawImage(sp.canvas, (pos[1] % k) * cw, Math.floor(pos[1] / k) * ch, cw, ch, 0, 0, W, H); }
  else { pintarGenerado(c, { paleta: d[3], arq: ARQ_APROX[d[4]] || "colinas", motivo: MOTIVO_APROX[d[5]] ? d[5] : "ninguno", semilla: hashId(d[0]) }); ultimo.aproximada = true; }
}
// La franja del texto: la central, salvo en las pocas plantillas que la tienen más abajo o más arriba (como en el servidor).
function franjaActual() {
  var y0 = estado.fondo === "plantilla" ? CAT.franjas[estado.pieza] : undefined;
  return y0 === undefined ? FRANJA : { x0: FRANJA.x0, x1: FRANJA.x1, y0: y0, y1: y0 + FRANJA.y1 - FRANJA.y0 };
}
