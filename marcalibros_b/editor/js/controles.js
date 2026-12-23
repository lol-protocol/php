// Controles: pestañas, paletas, semilla, subida de la imagen y copia de la receta.
"use strict";
function fondo(t) {
  estado.fondo = t;
  ["generado", "plantilla", "imagen"].forEach(function (n) { $("t-" + n).setAttribute("aria-pressed", t === n); $("p-" + n).hidden = t !== n; });
  if (t === "plantilla") listarPiezas();
  render();
}
$("t-generado").onclick = function () { fondo("generado"); }; $("t-plantilla").onclick = function () { fondo("plantilla"); }; $("t-imagen").onclick = function () { fondo("imagen"); };
Object.keys(PALETAS).forEach(function (k) {
  var p = PALETAS[k], b = document.createElement("button"); b.type = "button"; b.className = "paleta"; b.setAttribute("aria-pressed", k === estado.paleta); b.dataset.k = k;
  b.innerHTML = "<i style='background:linear-gradient(" + p.a + "," + p.b + " 62%," + p.c + " 62%)'></i>" + p.n;
  b.onclick = function () { estado.paleta = k; document.querySelectorAll(".paleta").forEach(function (x) { x.setAttribute("aria-pressed", x.dataset.k === k); }); render(); };
  $("paletas").appendChild(b);
});
$("arq").onchange = function () { estado.arq = this.value; render(); };
$("motivo").onchange = function () { estado.motivo = this.value; render(); };
$("motivo").value = estado.motivo; $("semilla").value = estado.semilla;
$("semilla").oninput = function () { var v = Math.floor(Number(this.value)); estado.semilla = isFinite(v) && v >= 0 ? Math.min(v, 4294967295) : 0; render(); };
$("azar").onclick = function () { estado.semilla = Math.floor(Math.random() * 100000); $("semilla").value = estado.semilla; render(); };
["frase", "autor"].forEach(function (id) { $(id).oninput = render; }); $("tono").onchange = render;
["zoom", "px", "py"].forEach(function (id) { $(id).oninput = function () { estado[id] = Number(this.value); render(); }; });

var subida = 0;  // la última elegida: si una imagen anterior tarda más en abrirse, se ignora
$("archivo").onchange = function () {
  var f = this.files && this.files[0], turno = ++subida; ultimo.errorImagen = ""; estado.img = null; $("ajustes-imagen").hidden = true;
  if (!f) { render(); return; }
  function fallo(m) { if (turno !== subida) return; ultimo.errorImagen = m; $("info-imagen").textContent = m; render(); }
  if (["image/jpeg", "image/png", "image/webp"].indexOf(f.type) < 0) return fallo("Solo se aceptan imágenes JPG, PNG o WebP.");
  if (f.size > MAX_BYTES) return fallo("El archivo pesa más de " + MAX_BYTES / 1048576 + " MB.");
  createImageBitmap(f).then(function (bm) {
    if (turno !== subida) return;
    if (bm.width * bm.height > MAX_PIXELES) return fallo("La imagen supera los " + MAX_PIXELES / 1e6 + " megapíxeles.");
    if (Math.max(bm.width, bm.height) > MAX_LADO) return fallo("La imagen mide más de " + MAX_LADO + " píxeles de lado.");
    if (bm.width < MIN_ANCHO || bm.height < MIN_ALTO) return fallo("La imagen es demasiado pequeña (mínimo " + MIN_ANCHO + " × " + MIN_ALTO + ").");
    if (anchoMaximo(bm) < MIN_ANCHO) return fallo("La imagen es demasiado alargada: al reducirla no cabe el recorte 1:7.");
    estado.img = { bitmap: bm }; estado.zoom = 1; estado.px = 0.5; estado.py = 0.5; $("zoom").value = 1; $("px").value = 0.5; $("py").value = 0.5;
    $("ajustes-imagen").hidden = false; $("info-imagen").textContent = bm.width + " × " + bm.height + " px. Encuadra la tira con los controles.";
    render();
  }, function () { fallo("No se pudo leer la imagen."); });
};

$("copiar").onclick = function () {
  var t = $("receta").textContent, ok = function () { $("copiado").textContent = "Receta copiada."; }, sel = function () { var r = document.createRange(); r.selectNodeContents($("receta")); var s = getSelection(); s.removeAllRanges(); s.addRange(r); $("copiado").textContent = "Selecciona y copia con Ctrl+C."; };
  try { navigator.clipboard.writeText(t).then(ok, sel); } catch (e) { sel(); }
};

render();
if (document.fonts && document.fonts.ready) document.fonts.ready.then(render);
