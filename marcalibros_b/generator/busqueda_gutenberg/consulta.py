"""La consulta a Gutendex y el informe de candidatos por autor."""
import json
import urllib.parse
import urllib.request

from modelo import autor_del_libro, obras_del_libro
from nucleo.piezas import recorrer_autores


API = "https://gutendex.com/books/"


def consultar(busqueda):
    """Todas las páginas de resultados de Gutendex para una búsqueda."""
    url, libros = f"{API}?{urllib.parse.urlencode({'search': busqueda})}", []
    while url:
        with urllib.request.urlopen(url, timeout=30) as r:
            datos = json.load(r)
        libros += datos["results"]
        url = datos.get("next")
    return libros


def _celda(valor):
    """Un valor dentro de una tabla de Markdown: en una línea y con las barras escapadas (hay títulos con saltos de línea)."""
    return " ".join(str(valor).split()).replace("|", "\\|")


def fila_de_libro(libro, autor):
    """Fila del informe. «Coincide con» lista las obras del catálogo cuyo título se parece al del libro."""
    autores = "; ".join(f"{a['name']} ({a.get('birth_year')}–{a.get('death_year')})" for a in libro["authors"])
    obras = ", ".join(o["titulo"] for o, ok in zip(autor["obras"], obras_del_libro(libro, autor)) if ok)
    celdas = (libro["id"], libro["title"], ", ".join(libro["languages"]), autores, obras)
    return "| " + " | ".join(_celda(c) for c in celdas) + " |"


def informe(config, movimiento=None, buscar=consultar):
    lineas = ["# Candidatos de Gutenberg (sin verificar)", "",
              "Generado por `generator/bin/verificar_gutenberg.py`. Marcar `verificado` en la taxonomía "
              "solo con id comprobado a mano contra gutenberg.org/ebooks/<id>.", ""]
    for mov, autor in recorrer_autores(config, movimiento):
        todos = buscar(autor["nombre"])
        libros = [b for b in todos if autor_del_libro(b, autor)]  # la búsqueda por nombre trae también a otros
        lineas += [f"## {autor['nombre']} ({mov['id']}/{autor['id']}) — {len(libros)} del autor, {len(todos) - len(libros)} descartados", "",
                   "Obras de la taxonomía: " + (", ".join(o["titulo"] for o in autor["obras"]) or "(ninguna aún)"),
                   "", "| id | título | idiomas | autores | coincide con |", "|---|---|---|---|---|"]
        lineas += [fila_de_libro(b, autor) for b in libros] + [""]
    return "\n".join(lineas) + "\n"
