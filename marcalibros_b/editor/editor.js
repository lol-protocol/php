(function () {
  "use strict";
  var ESC = 2;
  // Datos del generador (franja, tonos, paletas legibles, límites, catálogo): datos/generados/editor-datos.js,
  // que escribe generator/bin/editor_datos.py y define window.DATOS_EDITOR.
  var D = window.DATOS_EDITOR;
  if (!D) { document.body.innerHTML = '<p style="padding:2rem;font:16px sans-serif">Faltan los datos del editor: '
    + 'abre esta página desde <code>marcalibros_b/editor/</code> con <code>datos/generados/editor-datos.js</code> en su sitio, '
    + 'o usa la copia de <code>python generator/bin/editor_datos.py --empaquetar</code>.</p>'; return; }
  var W = D.ancho, H = D.alto;
  var FRANJA = D.franja;
  var MIN_CONTRASTE = D.minContraste, VELOS = D.velos, TONOS = D.tonos;
  var MAX_BYTES = D.maxBytes, MAX_PIXELES = D.maxPixeles, LADO_GUARDADO = D.ladoGuardado;
  var PALETAS = D.paletas;

  var $ = function (id) { return document.getElementById(id); };
  var lienzo = $("lienzo"), ctx = lienzo.getContext("2d");
  var mini = $("mini"), mctx = mini.getContext("2d");
  var CAT = D.catalogo, PALETAS_TODAS = Object.assign({}, D.paletasCatalogo, PALETAS);
  var estado = { fondo: "generado", paleta: "atardecer", arq: "colinas", motivo: "luna", semilla: 7, pieza: null,
                 img: null, zoom: 1, px: 0.5, py: 0.5, uid: azarHex(32) };
  var ultimo = { tono: "claro", contraste: 0, velo: 0, error: "", recorte: null, errorImagen: "" };

  function azarHex(n) { var a = new Uint8Array(n / 2); (window.crypto || {}).getRandomValues ? crypto.getRandomValues(a) : a.forEach(function (_, i) { a[i] = Math.random() * 256; });
    return Array.prototype.map.call(a, function (b) { return ("0" + b.toString(16)).slice(-2); }).join(""); }
  function rng(seed) { var t = seed >>> 0; return function () { t += 0x6D2B79F5; var r = Math.imul(t ^ (t >>> 15), 1 | t); r ^= r + Math.imul(r ^ (r >>> 7), 61 | r); return ((r ^ (r >>> 14)) >>> 0) / 4294967296; }; }

  // ---------- color y contraste ----------
  function lum(r, g, b) { function f(v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); } return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b); }
  function hex(h) { return [1, 3, 5].map(function (i) { return parseInt(h.slice(i, i + 2), 16); }); }
  function contrasteTono(datos, tono) { // percentil 10 del contraste, como qa.py
    var t = hex(TONOS[tono]), lt = lum(t[0], t[1], t[2]), r = [];
    for (var i = 0; i < datos.length; i += 16) { var l = lum(datos[i], datos[i + 1], datos[i + 2]); var hi = Math.max(l, lt), lo = Math.min(l, lt); r.push((hi + 0.05) / (lo + 0.05)); }
    r.sort(function (a, b) { return a - b; }); return r[Math.floor(r.length * 0.1)];
  }
  function mezclar(datos, color, op) { var c = hex(color), out = new Uint8ClampedArray(datos.length);
    for (var i = 0; i < datos.length; i += 4) { for (var k = 0; k < 3; k++) out[i + k] = datos[i + k] * (1 - op) + c[k] * op; out[i + 3] = 255; } return out; }

  // ---------- fondos ----------
  function colinas(r, base, amp, paso) {
    var f = [0, 1, 2].map(function () { return [r() * 0.8 + 0.8, r() * 6.28, r() * 0.65 + 0.35]; }), s = f.reduce(function (a, q) { return a + q[2]; }, 0), pts = [];
    for (var x = 0; x <= W + paso; x += paso) { var t = x / W, y = base - amp * f.reduce(function (a, q) { return a + q[2] * (0.5 + 0.5 * Math.sin(2 * Math.PI * q[0] * t + q[1])); }, 0) / s; pts.push([x, y]); }
    return pts;
  }
  function picos(r, base, amp) { var pts = [], x = 0; while (x <= W + 20) { pts.push([x, base - amp * (0.25 + 0.75 * r())]); x += 14 + r() * 22; if (pts.length % 2 === 0) pts.push([x - 6, base - amp * 0.1]); } return pts; }
  function poli(c, pts, color) { c.beginPath(); c.moveTo(pts[0][0], pts[0][1]); pts.forEach(function (p) { c.lineTo(p[0], p[1]); }); c.lineTo(W + 20, H); c.lineTo(-20, H); c.closePath(); c.fillStyle = color; c.fill(); }
  function yEn(pts, x) { var m = pts[0]; pts.forEach(function (p) { if (Math.abs(p[0] - x) < Math.abs(m[0] - x)) m = p; }); return m[1]; }

  function pintarGenerado(c, g) {
    g = g || estado;
    var p = PALETAS_TODAS[g.paleta], r = rng(g.semilla * 7919 + 13);
    var g = c.createLinearGradient(0, 0, 0, H);
    if (r() < 0.4) { g.addColorStop(0, p.b); g.addColorStop(1, p.a); } else { g.addColorStop(0, p.a); g.addColorStop(1, p.b); }
    c.fillStyle = g; c.fillRect(0, 0, W, H);
    var luna = g.motivo === "luna", cx = (0.3 + r() * 0.4) * W, cy = (luna ? 0.12 + r() * 0.1 : 0.08 + r() * 0.16) * H, rad = luna ? 46 : 20 + r() * 10;
    c.beginPath(); c.arc(cx, cy, rad, 0, 6.2832); c.fillStyle = p.s; c.fill();
    var lejos, cerca;
    if (g.arq === "montanas") { lejos = picos(r, 0.74 * H, 150); cerca = picos(r, 0.88 * H, 90); }
    else if (g.arq === "llanura") { lejos = colinas(r, 0.8 * H, 14, 10); cerca = colinas(r, 0.9 * H, 10, 10); }
    else { lejos = colinas(r, 0.76 * H, 120, 8); cerca = colinas(r, 0.86 * H, 100, 8); }
    poli(c, lejos, p.l);
    var mx = (0.3 + r() * 0.4) * W, my = yEn(lejos, mx) + 2;
    if (g.motivo === "cipres") for (var k = -1; k <= 1; k++) cipres(c, mx + k * 16, my + (k % 2 ? 4 : 0), 100 + r() * 50, p.f);
    if (g.motivo === "arbol") arbol(c, mx, my, 110, p.f);
    poli(c, cerca, p.c);
  }
  function cipres(c, x, y, h, col) { var w = h * 0.16; c.beginPath(); c.moveTo(x, y - h); c.quadraticCurveTo(x + w, y - h * 0.4, x + w * 0.7, y); c.lineTo(x - w * 0.7, y); c.quadraticCurveTo(x - w, y - h * 0.4, x, y - h); c.fillStyle = col; c.fill(); }
  function arbol(c, x, y, h, col) { c.fillStyle = col; c.fillRect(x - 2, y - h * 0.4, 4, h * 0.4); c.beginPath(); c.arc(x, y - h * 0.6, h * 0.3, 0, 6.2832); c.fill(); }

  // ---------- plantillas del catálogo ----------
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
      if (t === "g") { var g = c.createLinearGradient(0, 0, 0, H); g.addColorStop(0, p[1]); p[3].forEach(function (s) { g.addColorStop(s[0], s[1]); }); g.addColorStop(1, p[2]); c.fillStyle = g; c.fillRect(0, 0, W, H); }
      else if (t === "c") { c.beginPath(); c.arc(p[1], p[2], p[3], 0, 6.2832); c.fillStyle = p[4]; c.fill(); }
      else if (t === "p") { var v = p[2]; c.beginPath(); c.moveTo(v[0], v[1]); for (var i = 2; i < v.length; i += 2) c.lineTo(v[i], v[i + 1]); c.closePath(); c.fillStyle = p[1]; c.fill("evenodd"); }
      else if (t === "v") { c.globalAlpha = p[6]; c.fillStyle = p[5]; c.fillRect(p[1], p[2], p[3] - p[1], p[4] - p[2]); c.globalAlpha = 1; }
    });
  }
  function hashId(t) { var h = 2166136261; for (var i = 0; i < t.length; i++) { h ^= t.charCodeAt(i); h = Math.imul(h, 16777619); } return (h >>> 0) % 100000; }
  function datosPieza(id) { for (var i = 0; i < CAT.piezas.length; i++) if (CAT.piezas[i][0] === id) return CAT.piezas[i]; return null; }
  function pintarPlantilla(c) {
    var d = estado.pieza && datosPieza(estado.pieza);
    if (!d) { c.fillStyle = "#888"; c.fillRect(0, 0, W, H); return; }
    var pos = posiciones[d[0]], sp = sprite(pos[0]), cw = D.sprites.celda[0], ch = D.sprites.celda[1], k = D.sprites.columnas, ve = escenasDe(pos[0]);
    if (ve) pintarEscena(c, ve[pos[1]]);
    else if (sp.ok) { c.drawImage(sp.canvas, (pos[1] % k) * cw, Math.floor(pos[1] / k) * ch, cw, ch, 0, 0, W, H); ultimo.aproximada = false; }
    else { pintarGenerado(c, { paleta: d[3], arq: ARQ_APROX[d[4]] || "colinas", motivo: MOTIVO_APROX[d[5]] ? d[5] : "ninguno", semilla: hashId(d[0]) }); ultimo.aproximada = true; }
  }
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

  // ---------- texto ----------
  function partir(c, texto, ancho) { var lineas = [], act = ""; texto.split(/\s+/).filter(Boolean).forEach(function (w) { var t = act ? act + " " + w : w; if (act && c.measureText(t).width > ancho) { lineas.push(act); act = w; } else act = t; }); if (act) lineas.push(act); return lineas; }
  function disponerTexto(c, frase, autor) {
    var ancho = FRANJA.x1 - FRANJA.x0 - 20, tam = 15, tamA = 11, il = 1.32;
    c.font = "italic 400 " + tam + "px 'Crimson Pro', Georgia, serif"; var ls = partir(c, frase, ancho);
    c.font = "italic 400 " + tamA + "px 'Crimson Pro', Georgia, serif"; var as = autor ? partir(c, "— " + autor, ancho) : [];
    var alto = ls.length * tam * il + (as.length ? 10 + as.length * tamA * il : 0);
    return { ls: ls, as: as, tam: tam, tamA: tamA, il: il, alto: alto };
  }
  function dibujarTexto(c, d, color) {
    var y = FRANJA.y0 + ((FRANJA.y1 - FRANJA.y0) - d.alto) / 2 + d.tam, cx = (FRANJA.x0 + FRANJA.x1) / 2;
    c.fillStyle = color; c.textAlign = "center";
    c.font = "italic 400 " + d.tam + "px 'Crimson Pro', Georgia, serif"; d.ls.forEach(function (l) { c.fillText(l, cx, y); y += d.tam * d.il; });
    if (d.as.length) { y += 10; c.font = "italic 400 " + d.tamA + "px 'Crimson Pro', Georgia, serif"; d.as.forEach(function (l) { c.fillText(l, cx, y); y += d.tamA * d.il; }); }
    c.textAlign = "start";
  }

  // ---------- render ----------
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

  // ---------- receta ----------
  function construir() {
    var fondo;
    if (estado.fondo === "imagen") {
      var r = ultimo.recorte || { x: 0, y: 0, ancho: 50, alto: 350 };
      fondo = { tipo: "imagen", imagen: "0".repeat(32), recorte: { x: r.x, y: r.y, ancho: r.ancho, alto: r.alto } };
    } else if (estado.fondo === "plantilla") fondo = { tipo: "plantilla", pieza: estado.pieza || "" };
    else fondo = { tipo: "generado", paleta: estado.paleta, arquetipo: estado.arq, motivo: estado.motivo, semilla: estado.semilla };
    var receta = { fondo: fondo }, frase = $("frase").value.trim();
    if (frase) { receta.texto = { frase: frase }; var a = $("autor").value.trim(); if (a) receta.texto.autor = a; if ($("tono").value !== "auto") receta.texto.tono = $("tono").value; else receta.texto.tono = ultimo.tono; }
    return { id: "usr:" + estado.uid, origen: "usuario", version: 1, propietario: "tu-cuenta", creado: new Date().toISOString().replace(/\.\d+Z$/, "Z"), visibilidad: "privado", receta: receta };
  }
  function problemas(doc) {
    var e = [], f = doc.receta.fondo;
    if (f.tipo === "imagen") {
      if (!estado.img) e.push("Falta la imagen.");
      if (ultimo.errorImagen) e.push(ultimo.errorImagen);
      if (f.recorte.alto - 7 * f.recorte.ancho > 1 || 7 * f.recorte.ancho - f.recorte.alto > 1) e.push("El recorte no es 1:7.");
    } else if (f.tipo === "plantilla") {
      if (!f.pieza) e.push("Elige una plantilla del catálogo.");
      else if (!datosPieza(f.pieza)) e.push("La plantilla no existe en el catálogo.");
    } else {
      if (!/^[0-9]+$/.test(String(f.semilla)) || f.semilla > 4294967295) e.push("La semilla debe ser un entero entre 0 y 4294967295.");
    }
    var t = doc.receta.texto;
    if (t && (t.frase.length < 1 || t.frase.length > 200)) e.push("La frase debe tener entre 1 y 200 caracteres.");
    if (t && t.autor && t.autor.length > 60) e.push("La autoría admite hasta 60 caracteres.");
    if (ultimo.error) e.push(ultimo.error);
    return e;
  }
  function salida() {
    var doc = construir(), errores = problemas(doc);
    $("receta").textContent = JSON.stringify(doc, null, 2);
    $("avisos").innerHTML = ""; (errores.length ? errores : ["La receta cumple el esquema."]).forEach(function (m) { var li = document.createElement("li"); li.textContent = m; if (!errores.length) li.className = "bien"; $("avisos").appendChild(li); });
    var caja = $("estado"), t = doc.receta.texto;
    caja.className = "estado " + (errores.length ? "mal" : "ok");
    caja.innerHTML = errores.length ? "<b>Receta con errores.</b> Revisa la lista de abajo." : "<b>Receta válida.</b> " + (ultimo.aproximada ? "Vista aproximada: faltan las escenas de las plantillas. " : "") + (t && ultimo.contraste ? "Contraste del texto " + ultimo.contraste.toFixed(1).replace(".", ",") + ":1" + (ultimo.velo ? ", con velo del " + Math.round(ultimo.velo * 100) + " %." : ".") : "Sin texto.");
    $("copiar").disabled = errores.length > 0;
    $("cuenta").textContent = $("frase").value.length + " / 200";
  }

  // ---------- controles ----------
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
})();
