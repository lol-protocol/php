// Editor: controles.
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

$("archivo").onchange = function () {
  var f = this.files && this.files[0]; ultimo.errorImagen = ""; estado.img = null; $("ajustes-imagen").hidden = true;
  if (!f) { render(); return; }
  function fallo(m) { ultimo.errorImagen = m; $("info-imagen").textContent = m; render(); }
  if (["image/jpeg", "image/png", "image/webp"].indexOf(f.type) < 0) return fallo("Solo se aceptan imágenes JPG, PNG o WebP.");
  if (f.size > MAX_BYTES) return fallo("El archivo pesa más de 5 MB.");
  createImageBitmap(f).then(function (bm) {
    if (bm.width * bm.height > MAX_PIXELES) return fallo("La imagen supera los 24 megapíxeles.");
    if (bm.width < 50 || bm.height < 350) return fallo("La imagen es demasiado pequeña (mínimo 50 × 350).");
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
