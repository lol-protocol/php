// Lista de plantillas del catálogo: filtros, paginación, autores y la elegida.
"use strict";
var MOSTRAR = 60, visibles = MOSTRAR;
function filtradas() {
  var m = $("f-mov").value, a = $("f-autor").value, g = $("f-gen").value, z = $("f-zona").value, l = $("f-len").value, q = $("f-buscar").value.trim().toLowerCase();
  return CAT.piezas.filter(function (p) { var au = CAT.autores[p[1]]; return (!m || au.m === m) && (!a || au.m + "/" + au.id === a) && (g === "" || String(p[6]) === g) && (z === "" || String(au.z) === z) && (l === "" || String(au.l) === l) && (!q || p[2].toLowerCase().indexOf(q) >= 0); });
}
function listarPiezas() {
  var todas = filtradas(), cont = $("piezas"), k = D.sprites.columnas;
  cont.innerHTML = "";
  todas.slice(0, visibles).forEach(function (p) {
    var pos = posiciones[p[0]], sp = sprite(pos[0]), au = CAT.autores[p[1]], pal = PALETAS_TODAS[p[3]];
    var b = document.createElement("button"); b.type = "button"; b.className = "pieza"; b.dataset.id = p[0]; b.title = p[2] + " · " + au.nombre;
    b.setAttribute("aria-label", p[2] + ", " + au.nombre); b.setAttribute("aria-pressed", p[0] === estado.pieza);
    var i = document.createElement("i");
    if (sp.ok) {
      var filas = Math.ceil((contadores[pos[0]] + 1) / k), col = pos[1] % k, fila = Math.floor(pos[1] / k);
      i.style.backgroundImage = "url(plantillas/" + pos[0] + ".jpg)"; i.style.backgroundSize = (k * 100) + "% " + (filas * 100) + "%";
      i.style.backgroundPosition = (k > 1 ? col * 100 / (k - 1) : 0) + "% " + (filas > 1 ? fila * 100 / (filas - 1) : 0) + "%";
    }
    else i.style.background = "linear-gradient(" + pal.a + "," + pal.b + " 62%," + pal.c + " 62%)";
    b.appendChild(i);
    b.onclick = function () { estado.pieza = p[0]; mostrarElegida(); listarPiezas(); render(); };
    cont.appendChild(b);
  });
  $("mas").hidden = todas.length <= visibles;
  $("cuenta-piezas").textContent = todas.length + (todas.length === 1 ? " plantilla" : " plantillas") + (todas.length > visibles ? ", se muestran " + visibles : "");
}
function mostrarElegida() {
  var d = estado.pieza && datosPieza(estado.pieza), e = $("elegida");
  e.innerHTML = ""; if (!d) { e.textContent = "Elige una plantilla."; return; }
  var au = CAT.autores[d[1]]; e.appendChild(document.createTextNode(d[2] + " ")); var s2 = document.createElement("small"); s2.textContent = "· " + au.nombre + " · " + CAT.generos[d[6]].nombre + " · " + d[0]; e.appendChild(s2);
}
CAT.movs.forEach(function (m) { var o = document.createElement("option"); o.value = m.id; o.textContent = m.nombre; $("f-mov").appendChild(o); });
function llenarAutores() {
  var m = $("f-mov").value, z = $("f-zona").value, l = $("f-len").value, sel = $("f-autor"), antes = sel.value;
  sel.innerHTML = '<option value="">Todos</option>';
  CAT.autores.forEach(function (a) {
    if ((!m || a.m === m) && (z === "" || String(a.z) === z) && (l === "" || String(a.l) === l)) { var o = document.createElement("option"); o.value = a.m + "/" + a.id; o.textContent = a.nombre; sel.appendChild(o); }
  });
  if (antes && Array.prototype.some.call(sel.options, function (o) { return o.value === antes; })) sel.value = antes;
}
$("f-mov").onchange = function () { llenarAutores(); visibles = MOSTRAR; listarPiezas(); };
CAT.generos.forEach(function (g, i) { var o = document.createElement("option"); o.value = String(i); o.textContent = g.nombre; $("f-gen").appendChild(o); });
$("f-gen").onchange = function () { visibles = MOSTRAR; listarPiezas(); };
CAT.zonas.forEach(function (z, i) { var o = document.createElement("option"); o.value = String(i); o.textContent = z.nombre; $("f-zona").appendChild(o); });
CAT.lenguas.forEach(function (l, i) { var o = document.createElement("option"); o.value = String(i); o.textContent = l.nombre; $("f-len").appendChild(o); });
$("f-zona").onchange = function () { llenarAutores(); visibles = MOSTRAR; listarPiezas(); };
$("f-len").onchange = function () { llenarAutores(); visibles = MOSTRAR; listarPiezas(); };
$("f-autor").onchange = function () { visibles = MOSTRAR; listarPiezas(); };
llenarAutores();  // sin movimiento elegido, el filtro ya ofrece todos los autores (antes quedaba vacío hasta elegir uno)
$("f-buscar").oninput = function () { visibles = MOSTRAR; listarPiezas(); };
$("mas").onclick = function () { visibles += MOSTRAR; listarPiezas(); };
