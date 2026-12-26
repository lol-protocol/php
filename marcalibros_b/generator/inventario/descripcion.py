"""Qué es cada archivo: su docstring o cabecera si la tiene, y si no, lo que dice su carpeta."""
import ast
import re

POR_CARPETA = (
    ("datos/generados/muestras/", "Pieza de muestra del catálogo (versionada)."),
    ("marca/iconos/", "Icono de la identidad de marca, generado por marca.py."),
    ("marca/logos/", "Logo de la identidad de marca, generado por marca.py."),
    ("marca/previews/", "Preview social de la marca, generado por marca.py."),
    ("marca/estados-vacios/", "Ilustración de estado vacío de Plataforma POS, generada por marca.py."),
    ("marca/cabeceras/", "Cabecera de pantalla de Plataforma POS, generada por marca.py."),
    ("datos/estaticos/fuentes/", "Fuente tipográfica que se hornea en las piezas."),
    ("editor/js/", "Módulo del editor web: script clásico que comparte el ámbito global con los demás de editor/js/."),
    ("datos/estaticos/ejemplos/", "Ejemplo de diseño o marca que valida el esquema JSON."),
)


POR_ARCHIVO = {
    "datos/estaticos/revision/REVISION-GUTENBERG.csv": "Lista de autores y obras para verificar a mano su id de Project Gutenberg.",
    "_Garbage/datos/estaticos/revision/REVISION-GUTENBERG.csv": "La lista anterior sin rellenar; gutenberg_manual.py lista la escribe de nuevo.",
    "_Garbage/generator/bin/revision_web.css": "De generator/bin/revision_web.html: una variable de color que nada usaba.",
    "datos/generados/manifest.json": "Índice generado de todas las piezas del catálogo (id, archivo, paleta, región, lengua…).",
    "datos/estaticos/catalogo/motivos.yaml": "Biblioteca de motivos: qué dibuja cada uno y en qué movimientos aparece.",
    "datos/estaticos/esquemas/diseno.schema.json": "Esquema JSON de un diseño del editor.",
    "datos/estaticos/esquemas/marca.schema.json": "Esquema JSON de una marca guardada en un texto (posición, etiqueta e id del diseño).",
    "editor/index.html": "El editor web de marcalibros: el HTML de una página estática que carga editor.css, los módulos de editor/js/ y datos/generados/editor-datos.js.",
    "editor/editor.css": "Estilo del editor web (tokens de la marca de Plataforma POS).",
    "datos/generados/editor-datos.js": "Los datos del generador que usa el editor (franja, tonos, paletas, límites y catálogo), generados por editor_datos.py.",
    "generator/requirements-dev.txt": "Dependencias de desarrollo y de las pruebas del generador.",
    "generator/pagina_revision/web/index.html": "La página de revisión del catálogo; revision_web.py le incrusta los datos, los estilos y los scripts.",
    "generator/pagina_revision/web/revision.css": "Estilo de la página de revisión: colores, base, cabecera y progreso.",
    "generator/pagina_revision/web/fichas.css": "Estilo de la página de revisión: filtros, autor y fichas.",
    "marca/brand-tokens.yaml": "Tokens de la marca (colores, tipografías, medidas), generados por marca.py.",
    "datos/generados/hashes_referencia.json": "Hash de cada una de las 2000 piezas; detecta cualquier cambio de render (--actualizar).",
    "pytest.ini": "Configuración de pytest y la marca `lento`.",
}


def primera_linea(texto):
    for linea in texto.strip().split("\n"):
        if linea.strip():
            return linea.strip()
    return ""


def de_python(texto):
    try:
        doc = ast.get_docstring(ast.parse(texto))
    except SyntaxError:
        doc = None
    return primera_linea(doc) if doc else ""


def de_texto(ruta, texto):
    """Cabecera de un Markdown, YAML, INI o módulo del editor; vacío si no hay."""
    if ruta.endswith(".md"):
        m = re.match(r"\s*#+\s*(.+)", texto)
        return m.group(1).strip() if m else ""
    if ruta.endswith((".yaml", ".ini", ".gitignore", ".txt")):
        for linea in texto.split("\n")[:6]:
            if linea.startswith("#"):
                return linea.lstrip("# ").strip()
    if ruta.startswith(("editor/", "generator/pagina_revision/")) and ruta.endswith(".js") and texto.startswith("//"):
        return primera_linea(texto).lstrip("/ ")
    return ""


def describir(ruta, texto):
    """(descripción, de dónde sale: 'cabecera' o 'carpeta' o '')."""
    d = de_python(texto) if ruta.endswith(".py") and texto else de_texto(ruta, texto or "")
    d = d or POR_ARCHIVO.get(ruta, "")
    if d:
        return d, "cabecera"
    for prefijo, frase in POR_CARPETA:
        if ruta.startswith(prefijo):
            return frase, "carpeta"
    return "", ""
