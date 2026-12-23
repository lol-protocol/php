"""Validación de categorias.csv: las categorías gramaticales de las palabras de color."""
import re
from avisos import Avisos, ejemplos
from categorias_palabras import COLUMNAS, MAXIMO_SUFIJO, UPOS, clave_concepto, forma_de, lemas_de, palabras_esperadas
from md import exportables, orden_idiomas, texto_valido


def validar(filas, anotada, lexico, codigos, conceptos, errores):
    """Reglas de categorias.csv: formas, categorías, frase de ejemplo, orden y cobertura de los idiomas presentes."""
    av = Avisos("categorias.csv", errores)
    lemas = lemas_de(lexico)
    css = {f["nombre_ingles"] for f in anotada}
    orden_idioma = orden_idiomas(codigos)
    vistos, claves, presentes = set(), [], {}
    for n, fila in enumerate(filas, start=2):
        idioma, concepto, forma, categoria, ocurrencia, ejemplo = (fila[c] for c in COLUMNAS)
        if idioma not in orden_idioma or (concepto not in css and concepto not in conceptos):
            av.linea(n, f"idioma o concepto desconocido ({idioma}, {concepto})")
            continue
        esperada = forma_de(idioma, concepto, anotada, lemas)
        if esperada is None:
            av.linea(n, f"{concepto} no tiene forma en {idioma} (ni color CSS en inglés ni lema del léxico)")
            continue
        if forma != esperada:
            av.linea(n, f"la forma de {concepto} en {idioma} es {esperada!r}, no {forma!r}")
        if not forma.strip() or re.search(r"\s", forma):
            av.linea(n, f"la forma debe ser una sola palabra: {forma!r}")
        if categoria not in UPOS:
            av.linea(n, f"categoría desconocida {categoria!r} (debe ser {', '.join(UPOS)})")
        if not ocurrencia.casefold().startswith(forma.casefold()) or len(ocurrencia) > len(forma) + MAXIMO_SUFIJO:
            av.linea(n, f"la ocurrencia {ocurrencia!r} debe ser la forma {forma!r} con a lo sumo {MAXIMO_SUFIJO} letras más")
        if categoria == "PROPN" and not ocurrencia[:1].isupper():
            av.linea(n, f"un nombre propio se escribe con mayúscula inicial: {ocurrencia!r}")
        if not texto_valido(ejemplo, sin_espacios_sobrantes=True):
            av.linea(n, "ejemplo vacío, con espacios sobrantes o con '|' o saltos de línea")
        elif ejemplo[-1] not in ".!?":
            av.linea(n, "la frase de ejemplo debe terminar en '.', '!' o '?'")
        if not re.fullmatch(r"\w+", ocurrencia):
            av.linea(n, f"la ocurrencia {ocurrencia!r} debe tener solo letras y dígitos (es un token de ejemplos.conllu)")
        veces = len(re.findall(r"(?<!\w)" + re.escape(ocurrencia) + r"(?!\w)", ejemplo))
        if veces != 1:
            av.linea(n, f"la frase debe contener la ocurrencia {ocurrencia!r} una vez como palabra entera, no {veces}")
        clave = (idioma, concepto, categoria)
        av.repetido(vistos, clave, n, f"repetida {idioma}/{concepto}/{categoria}")
        presentes.setdefault(idioma, set()).add(concepto)
        claves.append((orden_idioma[idioma], clave_concepto(concepto, anotada, conceptos), UPOS.index(categoria) if categoria in UPOS else -1))
    adjetivos = {(f["idioma"], f["concepto"]) for f in filas if f["categoria"] == "ADJ"}
    for idioma, concepto in sorted({(f["idioma"], f["concepto"]) for f in filas} - adjetivos, key=lambda p: (orden_idioma.get(p[0], 0), p[1])):
        av.general(f"{idioma}/{concepto} no tiene la categoría ADJ (toda palabra de color puede ser adjetivo)")
    for idioma in sorted(presentes, key=orden_idioma.get):
        esperados = palabras_esperadas(idioma, anotada, lemas, conceptos)
        faltan, sobran = sorted(esperados - presentes[idioma]), sorted(presentes[idioma] - esperados)
        if faltan:
            av.general(f"a {idioma} le faltan {len(faltan)} palabras (por ejemplo {ejemplos(faltan)})")
        if sobran:
            av.general(f"{idioma} tiene {len(sobran)} conceptos que no son de una sola palabra (por ejemplo {ejemplos(sobran)})")
    av.orden(claves, "idioma, concepto (colores CSS primero, luego el léxico) y categoría (ADJ, NOUN, PROPN, VERB)")


__all__ = exportables(globals(), __name__)  # lo definido aquí, no lo importado
