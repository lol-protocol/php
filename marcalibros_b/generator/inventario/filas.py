"""Una fila del manifiesto por archivo que git rastrea en marcalibros_b/."""
import re
import subprocess

from nucleo.rutas import RAIZ

from .calidad import evaluar
from .descripcion import describir
from .medidas import (EMOJI, GUION, MARCADO, comentarios_almohadilla, comentarios_en_bloque, comentarios_python, datos_python,
                      definiciones_python, lineas_de_codigo)
from .version import VERSION_PROBADA, minima_python

COLUMNAS = ("archivo", "emoji", "que_es", "lenguaje", "version_probada", "version_minima_detectada", "lineas", "loc",
            "bytes", "definiciones", "lineas_de_comentario", "tiene_comentarios", "datos_en_duro", "contiene_emojis",
            "generado", "se_edita_a_mano", "calidad", "nota_de_calidad")
LENGUAJES = {".py": "Python", ".yaml": "YAML", ".json": "JSON", ".md": "Markdown", ".svg": "SVG", ".csv": "CSV",
             ".html": "HTML", ".js": "JavaScript", ".css": "CSS", ".txt": "Texto", ".ini": "INI", ".tsv": "TSV", ".ttf": "Fuente", ".otf": "Fuente",
             ".png": "PNG", ".jpg": "JPG", ".gitignore": "Texto"}
BINARIOS = (".ttf", ".otf", ".png", ".jpg")
GENERADOS = ("datos/generados/", "marca/", "manifiesto.tsv")
NO_APLICA = "—"


def archivos():
    salida = subprocess.run(["git", "ls-files", "-z", "."], cwd=RAIZ, capture_output=True, text=True, check=True).stdout
    return sorted(p for p in salida.split("\0") if p)


def emoji_de(ruta):
    if ruta.endswith(BINARIOS):
        return "🔤" if ruta.endswith((".ttf", ".otf")) else "🖼️"
    if ruta.endswith(".svg"):
        return "🎨"
    if ruta.endswith(".py"):
        return "🧪" if ruta.startswith("tests/") else "🐍"
    return {".md": "📖", ".yaml": "🧾", ".json": "🧾", ".csv": "🗂️", ".tsv": "🗂️", ".html": "🌐", ".js": "📜"}.get(
        "." + ruta.rsplit(".", 1)[-1], "⚙️")


def fila(ruta):
    ext = "." + ruta.rsplit(".", 1)[-1] if "." in ruta.rsplit("/", 1)[-1] else ""
    lenguaje = LENGUAJES.get(ext, "Texto")
    generado = ruta.startswith(GENERADOS)
    base = {"archivo": ruta, "emoji": emoji_de(ruta), "lenguaje": lenguaje, "generado": "sí" if generado else "no",
            "se_edita_a_mano": "no" if generado else "sí", "version_probada": NO_APLICA,
            "version_minima_detectada": NO_APLICA}
    datos = None if ruta == "manifiesto.tsv" else (RAIZ / ruta).read_bytes()
    base["bytes"] = NO_APLICA if datos is None else str(len(datos))
    texto = None if datos is None or ruta.endswith(BINARIOS) else datos.decode("utf-8")
    descripcion, _ = describir(ruta, texto or "")
    base["que_es"] = descripcion or ("Este manifiesto: una fila por archivo, con medidas, banderas y calidad."
                                     if ruta == "manifiesto.tsv" else "")
    if texto is None:
        base.update({c: NO_APLICA for c in COLUMNAS if c not in base})
        base["contiene_emojis"] = "no"
        base["calidad"], base["nota_de_calidad"] = ("—", "Binario o generado: no se evalúa como código")
        if not base["que_es"]:
            base["que_es"] = "Archivo binario."
        return base
    if ruta.endswith(".py"):
        con, solo = comentarios_python(texto)
        base["version_probada"], base["version_minima_detectada"] = VERSION_PROBADA, minima_python(texto)
        base["definiciones"] = str(definiciones_python(texto))
        dato = datos_python(texto)
    elif ruta.endswith((".svg", ".html")):
        con, solo = comentarios_en_bloque(texto, MARCADO)
        base["definiciones"], dato = NO_APLICA, 0
    elif ext in (".js", ".css"):
        con, solo = comentarios_en_bloque(texto, GUION)
        base["definiciones"], dato = NO_APLICA, 0
    else:
        con, solo = comentarios_almohadilla(texto) if ext in (".yaml", ".ini", ".gitignore") else (0, 0)
        base["definiciones"], dato = NO_APLICA, 0
    admite = ext in (".py", ".yaml", ".ini", ".gitignore", ".svg", ".html", ".js", ".css")  # lenguajes con comentarios
    es_dato = ext in (".json", ".yaml", ".csv", ".tsv") or dato > 0 or ruta.startswith(("datos/generados/", "marca/"))
    loc = lineas_de_codigo(texto, solo)
    pendientes = bool(re.search(r"(#|//|<!--)\s*(TODO|FIXME|XXX)\b", texto))
    base.update({"lineas": str(texto.count("\n") + (0 if texto.endswith("\n") else 1)), "loc": str(loc),
                 "lineas_de_comentario": str(con) if admite else NO_APLICA,
                 "tiene_comentarios": ("sí" if con else "no") if admite else NO_APLICA,
                 "datos_en_duro": "sí" if es_dato else "no", "contiene_emojis": "sí" if EMOJI.search(texto) else "no"})
    nivel, nota = evaluar(ruta.endswith(".py"), loc, bool(descripcion), bool(con) or not admite, pendientes)
    base["calidad"], base["nota_de_calidad"] = (NO_APLICA, "Generado: no se evalúa como código") if generado else (nivel, nota)
    return base
