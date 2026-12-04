"""Plantilla de la galería."""
from generar_rutas import RAIZ



GALERIA = RAIZ / "galeria.html"


_PLANTILLA_GALERIA = """<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Signos del zodiaco y horóscopo chino</title>
<!-- Generado por generar.py desde datos/signos.json. No editar a mano. -->
<style>
  :root { --fondo: #f4f4f6; --tarjeta: #ffffff; --texto: #1f2a44; --suave: #5b6478; --borde: #dde1ea; }
  @media (prefers-color-scheme: dark) {
    :root { --fondo: #10131a; --tarjeta: #181c26; --texto: #e8edf7; --suave: #a3abbd; --borde: #2a3040; }
  }
  body { margin: 0; background: var(--fondo); color: var(--texto); font: 15px/1.45 system-ui, sans-serif; }
  header { display: flex; flex-wrap: wrap; gap: 12px 20px; align-items: center; padding: 16px; }
  h1 { font-size: 1.2rem; margin: 0; flex: 1 1 100%; }
  label { color: var(--suave); }
  select { font: inherit; padding: 4px 6px; }
  h2 { font-size: 1rem; margin: 8px 16px; color: var(--suave); }
  .rejilla { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 12px; padding: 0 16px 16px; }
  figure { margin: 0; background: var(--tarjeta); border: 1px solid var(--borde); border-radius: 12px; padding: 10px; }
  img { width: 100%; height: auto; display: block; border-radius: 8px; }
  .sin-fondo img { background: #ffffff; }
  figcaption { margin-top: 8px; }
  figcaption b { display: block; }
  figcaption span { color: var(--suave); font-size: .9em; }
</style>
</head>
<body>
<header>
  <h1 id="titulo">Signos del zodiaco y horóscopo chino</h1>
  <label><span id="et-idioma">Idioma</span> <select id="idioma"></select></label>
  <label><span id="et-ilustracion">Ilustración</span>
    <select id="variante">
      <option value="constelaciones" id="op-con-fondo">Con fondo</option>
      <option value="constelaciones-sin-fondo" id="op-sin-fondo">Sin fondo</option>
    </select>
  </label>
</header>
<main id="contenido"></main>
<script>
const DATOS = __DATOS__;
const idioma = document.getElementById("idioma");
const variante = document.getElementById("variante");
for (const [codigo, nombre] of DATOS.idiomas) {
  // El nombre está en su propio idioma: se marca para que los lectores de pantalla lo pronuncien bien.
  const opcion = new Option(nombre + " (" + codigo + ")", codigo);
  opcion.lang = codigo;
  idioma.add(opcion);
}
function pintar() {
  const codigo = idioma.value, carpeta = variante.value, ui = DATOS.ui[codigo];
  const main = document.getElementById("contenido");
  // Toda la página en el idioma elegido: textos, lang y dirección.
  document.documentElement.lang = codigo;
  document.documentElement.dir = DATOS.rtl.includes(codigo) ? "rtl" : "ltr";
  document.title = ui.titulo;
  document.getElementById("titulo").textContent = ui.titulo;
  document.getElementById("et-idioma").textContent = ui.idioma;
  document.getElementById("et-ilustracion").textContent = ui.ilustracion;
  document.getElementById("op-con-fondo").textContent = ui.con_fondo;
  document.getElementById("op-sin-fondo").textContent = ui.sin_fondo;
  main.lang = codigo;
  main.dir = document.documentElement.dir;
  main.className = carpeta === "constelaciones" ? "" : "sin-fondo";
  main.replaceChildren();
  for (const [tipo, clave] of DATOS.grupos) {
    const h2 = document.createElement("h2");
    h2.textContent = ui[clave];
    const rejilla = document.createElement("div");
    rejilla.className = "rejilla";
    for (const s of DATOS.signos.filter(s => s.tipo === tipo)) {
      const fig = document.createElement("figure");
      const img = document.createElement("img");
      img.src = carpeta + "/" + (s.archivos[codigo] || s.id) + ".svg";
      img.alt = s.nombres[codigo];
      img.width = 200; img.height = 200;
      const pie = document.createElement("figcaption");
      const b = document.createElement("b");
      // U+FE0E pide el símbolo como texto; sin él, muchos sistemas pintan ♈ como emoji de color.
      b.textContent = (s.simbolo ? s.simbolo + "\\uFE0E " : "") + s.nombres[codigo];
      const span = document.createElement("span");
      span.textContent = s.descripciones[codigo];
      pie.append(b, span);
      fig.append(img, pie);
      rejilla.append(fig);
    }
    main.append(h2, rejilla);
  }
}
idioma.addEventListener("change", pintar);
variante.addEventListener("change", pintar);
pintar();
</script>
</body>
</html>
"""


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
