"""Lectura de archivos CoNLL-U (Universal Dependencies), solo lo que el etiquetador necesita.

Cada oración se devuelve como un dict:

    {"texto": "# text de la oración o None",
     "palabras": [(forma, upos), ...],            # palabras sintácticas, sin los rangos 4-5
     "tokens": [(forma_superficie, [formas], espacio_despues), ...]}

`tokens` agrupa las palabras en las formas que se ven en el texto: «del» es un token con dos
palabras, «de» y «el». Las líneas de palabras vacías (8.1) se ignoran.
"""
from pathlib import Path


def leer(ruta):
    """Devuelve la lista de oraciones de un archivo CoNLL-U."""
    oraciones = []
    texto = None
    palabras = []
    tokens = []
    rango = None  # (fin, forma, espacio) del token multipalabra abierto
    pendientes = []
    with Path(ruta).open(encoding="utf-8") as f:
        for linea in f:
            linea = linea.rstrip("\n")
            if not linea:
                if palabras:
                    oraciones.append({"texto": texto, "palabras": palabras, "tokens": tokens})
                texto, palabras, tokens, rango, pendientes = None, [], [], None, []
                continue
            if linea.startswith("#"):
                if linea.startswith("# text = "):
                    texto = linea[len("# text = "):]
                continue
            col = linea.split("\t")
            ident = col[0]
            if "." in ident:
                continue
            espacio = "SpaceAfter=No" not in col[9]
            if "-" in ident:
                inicio, fin = ident.split("-")
                rango = (int(fin), col[1], espacio)
                pendientes = []
                continue
            palabras.append((col[1], col[3]))
            if rango is not None:
                pendientes.append(col[1])
                if int(ident) == rango[0]:
                    tokens.append((rango[1], pendientes, rango[2]))
                    rango, pendientes = None, []
            else:
                tokens.append((col[1], [col[1]], espacio))
    if palabras:
        oraciones.append({"texto": texto, "palabras": palabras, "tokens": tokens})
    return oraciones
