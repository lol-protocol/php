// Receta: el JSON del diseño, sus errores y el aviso de estado.
"use strict";
function construir() {
  var fondo;
  if (estado.fondo === "imagen") {
    var r = ultimo.recorte || { x: 0, y: 0, ancho: MIN_ANCHO, alto: MIN_ALTO };
    fondo = { tipo: "imagen", imagen: "0".repeat(32), recorte: { x: r.x, y: r.y, ancho: r.ancho, alto: r.alto } };
  } else if (estado.fondo === "plantilla") fondo = { tipo: "plantilla", pieza: estado.pieza || "" };
  else fondo = { tipo: "generado", paleta: estado.paleta, arquetipo: estado.arq, motivo: estado.motivo, semilla: estado.semilla };
  var receta = { fondo: fondo }, escrito = textoEscrito();
  if (escrito.frase) {
    var tono = $("tono").value; receta.texto = { frase: escrito.frase };
    if (escrito.autor) receta.texto.autor = escrito.autor;
    receta.texto.tono = tono === "auto" ? ultimo.tono : tono;
  }
  return { id: "usr:" + estado.uid, origen: "usuario", version: 1, propietario: "tu-cuenta", creado: new Date().toISOString().replace(/\.\d+Z$/, "Z"), visibilidad: "privado", receta: receta };
}
function problemas(doc) {
  var e = [], f = doc.receta.fondo;
  if (f.tipo === "imagen") {
    if (!estado.img) e.push("Falta la imagen.");
    if (ultimo.errorImagen) e.push(ultimo.errorImagen);
    if (Math.abs(f.recorte.alto - 7 * f.recorte.ancho) > 1) e.push("El recorte no es 1:7.");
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
