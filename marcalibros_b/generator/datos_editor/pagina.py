"""La página del editor (editor/index.html): sus datos generados y su copia de un solo archivo."""
import json
import re
import shutil

from nucleo.rutas import GENERADOS, SALIDA

from .contenido import RAIZ, datos
from .miniaturas import SPRITES

PAGINA = RAIZ / "editor" / "index.html"
DATOS_JS = GENERADOS / "editor-datos.js"
ENLACE = '<script src="../datos/generados/editor-datos.js"></script>'
PAQUETE = SALIDA / "editor"
CABECERA = ("// Generado por generator/bin/editor_datos.py: no se edita a mano.\n"
            "// Lo que editor/index.html copia del generador (franja, tonos, paletas, límites y catálogo de plantillas).\n")
HOJA_LOCAL = re.compile(r'<link rel="stylesheet" href="([\w.-]+\.css)">')
SCRIPT_LOCAL = re.compile(r'<script src="((?:[\w-]+/)?[\w.-]+\.js)"></script>')


def corta(ruta):
    """La ruta relativa a la raíz de marcalibros_b (o tal cual, si cae fuera: en las pruebas, un directorio temporal)."""
    return ruta.relative_to(RAIZ) if ruta.is_relative_to(RAIZ) else ruta


def contenido_js():
    """El texto de `datos/generados/editor-datos.js`: la cabecera y `window.DATOS_EDITOR = {…};`."""
    return f"{CABECERA}window.DATOS_EDITOR = {json.dumps(datos(), ensure_ascii=False, indent=2)};\n"


def pagina_autocontenida(texto_pagina, texto_datos, carpeta=None):
    """La página con los datos, su hoja de estilo y sus scripts dentro (y `<!DOCTYPE html>`): un solo archivo."""
    if ENLACE not in texto_pagina:
        raise ValueError(f"la página no enlaza los datos ({ENLACE})")
    carpeta = carpeta or PAGINA.parent
    pagina = texto_pagina.replace(ENLACE, f"<script>\n{texto_datos}</script>", 1)
    pagina = HOJA_LOCAL.sub(lambda m: f"<style>\n{(carpeta / m[1]).read_text(encoding='utf-8')}</style>", pagina)
    pagina = SCRIPT_LOCAL.sub(lambda m: f"<script>\n{(carpeta / m[1]).read_text(encoding='utf-8')}</script>", pagina)
    return pagina if pagina.lstrip().lower().startswith("<!doctype") else "<!DOCTYPE html>\n" + pagina


def empaquetar():
    """Escribe `salida/editor/index.html` (autocontenida) y copia `editor/plantillas/` si ya está generada."""
    PAQUETE.mkdir(parents=True, exist_ok=True)
    destino = PAQUETE / "index.html"
    destino.write_text(pagina_autocontenida(PAGINA.read_text(encoding="utf-8"), contenido_js()), encoding="utf-8")
    if SPRITES.is_dir():
        shutil.copytree(SPRITES, PAQUETE / SPRITES.name, dirs_exist_ok=True)
    print(f"{corta(destino)} escrito" + ("" if SPRITES.is_dir() else " (sin plantillas/: corre --sprites antes)"))
    return 0


def comprobar():
    problemas = []
    if not DATOS_JS.is_file() or DATOS_JS.read_text(encoding="utf-8") != contenido_js():
        problemas.append(f"{corta(DATOS_JS)} no está al día con el generador")
    texto = PAGINA.read_text(encoding="utf-8")
    if ENLACE not in texto:
        problemas.append(f"{corta(PAGINA)} no enlaza los datos ({ENLACE})")
    for local in HOJA_LOCAL.findall(texto) + SCRIPT_LOCAL.findall(texto):
        if not (PAGINA.parent / local).is_file():
            problemas.append(f"{corta(PAGINA)} enlaza {local}, que no existe")
    for problema in problemas:
        print(problema + ": ejecuta python generator/bin/editor_datos.py")
    if not problemas:
        print(f"{corta(DATOS_JS)} al día")
    return 1 if problemas else 0


def escribir_datos():
    nuevo = contenido_js()
    ya = DATOS_JS.is_file() and DATOS_JS.read_text(encoding="utf-8") == nuevo
    DATOS_JS.parent.mkdir(parents=True, exist_ok=True)
    DATOS_JS.write_text(nuevo, encoding="utf-8")
    print(f"{corta(DATOS_JS)} " + ("ya estaba al día" if ya else "actualizado"))
    return 0
