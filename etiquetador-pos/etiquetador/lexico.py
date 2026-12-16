"""Léxico de colores de Listado-colores como lista de casos especiales.

`Listado-colores/exportes/lexico-ud.tsv` trae, para cada forma de un nombre de color en
español e inglés, las categorías UPOS que puede tener («rosa»: ADJ o NOUN; «Burdeos»: PROPN).
Son justo las palabras que un etiquetador confunde, así que el etiquetador las usa como
restricción: si una palabra está en el léxico, el modelo elige su etiqueta solo entre las
que el léxico permite.

La búsqueda es por la forma exacta: «rosa» en minúscula se restringe, pero «Rosa» con
mayúscula solo si el léxico la trae así, porque puede ser un nombre de persona.
"""
import csv
from pathlib import Path

RUTA = Path(__file__).resolve().parents[2] / "Listado-colores" / "exportes" / "lexico-ud.tsv"


def cargar(ruta=RUTA, idioma="es"):
    """Dict forma -> frozenset de etiquetas UPOS, solo del idioma pedido (código de 2 letras)."""
    lexico = {}
    with Path(ruta).open(encoding="utf-8", newline="") as f:
        for fila in csv.DictReader(f, delimiter="\t"):
            if fila["idioma"] != idioma:
                continue
            lexico.setdefault(fila["forma"], set()).add(fila["upos"])
    return {forma: frozenset(etiquetas) for forma, etiquetas in lexico.items()}
