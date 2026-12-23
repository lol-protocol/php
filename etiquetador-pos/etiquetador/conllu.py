"""Lectura de archivos CoNLL-U (Universal Dependencies), solo lo que el etiquetador necesita.

Cada oración se devuelve como un dict:

    {"texto": "# text de la oración o None",
     "palabras": [(forma, upos), ...],            # palabras sintácticas, sin los rangos 4-5
     "tokens": [(forma_superficie, [formas], espacio_despues), ...]}

`tokens` agrupa las palabras en las formas que se ven en el texto: «del» es un token con dos
palabras, «de» y «el». Las líneas de palabras vacías (8.1) se ignoran.
"""
from itertools import chain
from pathlib import Path


def bloques(ruta):
    """(comentarios, filas) de cada oración: {"text": "…"} de las líneas «# clave = valor» y las columnas.

    Trae todas las filas, también los rangos (4-5) y los nodos vacíos (8.1). Las oraciones sin filas no salen.
    """
    comentarios, filas = {}, []
    with Path(ruta).open(encoding="utf-8") as f:
        for linea in chain(f, [""]):   # la última oración puede no traer línea en blanco
            linea = linea.rstrip("\n")
            if not linea:
                if filas:
                    yield comentarios, filas
                comentarios, filas = {}, []
            elif linea.startswith("#"):
                clave, igual, valor = linea[1:].partition(" = ")
                if igual:
                    comentarios[clave.strip()] = valor
            else:
                filas.append(linea.split("\t"))


def es_palabra(fila):
    """Si la fila es una palabra sintáctica, y no un rango ni un nodo vacío."""
    return "-" not in fila[0] and "." not in fila[0]


def leer(ruta):
    """Devuelve la lista de oraciones de un archivo CoNLL-U."""
    oraciones = []
    for comentarios, filas in bloques(ruta):
        palabras, tokens = [], []
        fin_rango, abierto = 0, None   # última palabra del token multipalabra abierto y sus formas
        for fila in filas:
            ident, forma, espacio = fila[0], fila[1], "SpaceAfter=No" not in fila[9]
            if es_palabra(fila):
                palabras.append((forma, fila[3]))
                if int(ident) <= fin_rango:
                    abierto.append(forma)
                else:
                    tokens.append((forma, [forma], espacio))
            elif "-" in ident:
                fin_rango, abierto = int(ident.split("-")[1]), []
                tokens.append((forma, abierto, espacio))
        if palabras:
            oraciones.append({"texto": comentarios.get("text"), "palabras": palabras, "tokens": tokens})
    return oraciones


def separar(oracion):
    """(formas, etiquetas) de una oración de `leer`, que es como las pide el perceptrón."""
    return [p for p, _ in oracion["palabras"]], [e for _, e in oracion["palabras"]]


def comparar(etiquetar, oraciones):
    """(oración, [(etiqueta verdadera, la que puso `etiquetar`), …]) de cada oración de `leer`."""
    for o in oraciones:
        formas, verdades = separar(o)
        yield o, [(verdad, salio) for verdad, (salio, _) in zip(verdades, etiquetar(formas))]
