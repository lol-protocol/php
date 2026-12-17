"""Lo que comparten la validación y el informe de categorías: columnas, categorías UPOS y cómo hallar la palabra de cada concepto."""


COLUMNAS = ["idioma", "concepto", "forma", "categoria", "ocurrencia", "ejemplo"]


UPOS = ["ADJ", "NOUN", "PROPN", "VERB"]


# @deprecated desde la 2.0.0: ningún módulo ni prueba lo usa (el informe escribe los nombres a mano). Se conserva como referencia.
NOMBRES_UPOS = {"ADJ": "adjetivo", "NOUN": "sustantivo", "PROPN": "nombre propio", "VERB": "verbo"}


# Cuántas letras más que la forma puede tener la ocurrencia en la frase (plural, «-ed», «-s»).
MAXIMO_SUFIJO = 4


def lemas_de(lexico):
    """{(idioma, concepto): lema} del léxico básico."""
    return {(f["idioma"], f["concepto"]): f["forma"] for f in lexico if f["tipo"] == "lema"}


def forma_de(idioma, concepto, anotada, lemas):
    """La palabra de `concepto` en `idioma`: en inglés, la forma natural del color CSS si lo es; en lo demás, el lema del léxico."""
    for f in anotada:
        if idioma == "en" and f["nombre_ingles"] == concepto:
            return f["forma_natural_en"]
    return lemas.get((idioma, concepto))


def palabras_esperadas(idioma, anotada, lemas, conceptos):
    """Los conceptos de `idioma` cuya palabra es una sola: los que categorias.csv debe cubrir si el idioma está."""
    esperados = {c for c in conceptos if " " not in (lemas.get((idioma, c)) or " ")}
    if idioma == "en":
        esperados |= {f["nombre_ingles"] for f in anotada if " " not in f["forma_natural_en"]}
    return esperados


def clave_concepto(concepto, anotada, conceptos):
    """El orden de los conceptos: primero los colores CSS en el orden de colores.csv, luego los demás del léxico."""
    for n, f in enumerate(anotada):
        if f["nombre_ingles"] == concepto:
            return n
    return 1000 + conceptos.index(concepto)


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
