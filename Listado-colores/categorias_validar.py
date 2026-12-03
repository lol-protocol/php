"""Validación de categorias.csv: las categorías gramaticales de las palabras de color."""
import re
from md import celda, orden_idiomas, texto_valido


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


def validar(filas, anotada, lexico, codigos, conceptos, errores):
    lemas = lemas_de(lexico)
    css = {f["nombre_ingles"] for f in anotada}
    orden_idioma = orden_idiomas(codigos)
    vistos, claves, presentes = set(), [], {}
    for n, fila in enumerate(filas, start=2):
        idioma, concepto, forma, categoria, ocurrencia, ejemplo = (fila[c] for c in COLUMNAS)
        donde = f"categorias.csv línea {n}"
        if idioma not in orden_idioma or (concepto not in css and concepto not in conceptos):
            errores.append(f"{donde}: idioma o concepto desconocido ({idioma}, {concepto})")
            continue
        esperada = forma_de(idioma, concepto, anotada, lemas)
        if esperada is None:
            errores.append(f"{donde}: {concepto} no tiene forma en {idioma} (ni color CSS en inglés ni lema del léxico)")
            continue
        if forma != esperada:
            errores.append(f"{donde}: la forma de {concepto} en {idioma} es {esperada!r}, no {forma!r}")
        if not forma.strip() or re.search(r"\s", forma):
            errores.append(f"{donde}: la forma debe ser una sola palabra: {forma!r}")
        if categoria not in UPOS:
            errores.append(f"{donde}: categoría desconocida {categoria!r} (debe ser {', '.join(UPOS)})")
        if not ocurrencia.casefold().startswith(forma.casefold()) or len(ocurrencia) > len(forma) + MAXIMO_SUFIJO:
            errores.append(f"{donde}: la ocurrencia {ocurrencia!r} debe ser la forma {forma!r} con a lo sumo {MAXIMO_SUFIJO} letras más")
        if categoria == "PROPN" and not ocurrencia[:1].isupper():
            errores.append(f"{donde}: un nombre propio se escribe con mayúscula inicial: {ocurrencia!r}")
        if not texto_valido(ejemplo, sin_espacios_sobrantes=True):
            errores.append(f"{donde}: ejemplo vacío, con espacios sobrantes o con '|' o saltos de línea")
        elif ejemplo[-1] not in ".!?":
            errores.append(f"{donde}: la frase de ejemplo debe terminar en '.', '!' o '?'")
        if not re.fullmatch(r"\w+", ocurrencia):
            errores.append(f"{donde}: la ocurrencia {ocurrencia!r} debe tener solo letras y dígitos (es un token de ejemplos.conllu)")
        veces = len(re.findall(r"(?<!\w)" + re.escape(ocurrencia) + r"(?!\w)", ejemplo))
        if veces != 1:
            errores.append(f"{donde}: la frase debe contener la ocurrencia {ocurrencia!r} una vez como palabra entera, no {veces}")
        clave = (idioma, concepto, categoria)
        if clave in vistos:
            errores.append(f"{donde}: repetida {idioma}/{concepto}/{categoria}")
        vistos.add(clave)
        presentes.setdefault(idioma, set()).add(concepto)
        claves.append((orden_idioma[idioma], clave_concepto(concepto, anotada, conceptos), UPOS.index(categoria) if categoria in UPOS else -1))
    adjetivos = {(f["idioma"], f["concepto"]) for f in filas if f["categoria"] == "ADJ"}
    for idioma, concepto in sorted({(f["idioma"], f["concepto"]) for f in filas} - adjetivos, key=lambda p: (orden_idioma.get(p[0], 0), p[1])):
        errores.append(f"categorias.csv: {idioma}/{concepto} no tiene la categoría ADJ (toda palabra de color puede ser adjetivo)")
    for idioma in sorted(presentes, key=orden_idioma.get):
        esperados = palabras_esperadas(idioma, anotada, lemas, conceptos)
        faltan, sobran = sorted(esperados - presentes[idioma]), sorted(presentes[idioma] - esperados)
        if faltan:
            errores.append(f"categorias.csv: a {idioma} le faltan {len(faltan)} palabras (por ejemplo {', '.join(faltan[:5])})")
        if sobran:
            errores.append(f"categorias.csv: {idioma} tiene {len(sobran)} conceptos que no son de una sola palabra (por ejemplo {', '.join(sobran[:5])})")
    if claves != sorted(claves):
        errores.append("categorias.csv: las filas deben ir ordenadas por idioma, concepto (colores CSS primero, luego el léxico) y categoría (ADJ, NOUN, PROPN, VERB)")


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
