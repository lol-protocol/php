"""Los textos de los libros y las letras que les faltan: de ahí salen las letras que `glifos-extra.py` pide a la fuente."""

import csv
import json
import unicodedata
from pathlib import Path

from comun import anchos


def letras_de(origen: Path) -> str:
    """Todo el texto de un CSV o un JSON de libros."""
    if origen.suffix.lower() == ".json":
        return origen.read_text(encoding="utf-8")
    contenido = origen.read_text(encoding="utf-8-sig")
    # Cada celda va separada por un espacio: así una palabra no se pega con la de la celda de al lado.
    return " ".join(" ".join(fila) for fila in csv.reader(contenido.splitlines()))


def cubiertas() -> set[int]:
    """Las letras que ya tienen las fuentes del proyecto, según datos/tablas/anchos.json."""
    datos = anchos()
    codigos: set[int] = set()
    for estilos in datos["caras"].values():
        for pesos in estilos.values():
            for cara in pesos.values():
                codigos |= {int(c) for c in cara["anchos"]}
    return codigos


def nucleo(palabra: str) -> str:
    """La palabra sin los signos de puntuación y los símbolos pegados al principio y al final («palabra», palabra.)."""
    def es_signo(c: str) -> bool:
        return unicodedata.category(c)[0] in "PS"
    i, j = 0, len(palabra)
    while i < j and es_signo(palabra[i]):
        i += 1
    while j > i and es_signo(palabra[j - 1]):
        j -= 1
    return palabra[i:j]
