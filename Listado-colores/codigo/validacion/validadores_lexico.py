"""Validación del léxico básico (lexico-basico.csv): formas, flexiones y colores a los que remiten."""
import re
from constantes import (
    BASICOS, COLUMNAS_LEXICO, CONCEPTOS, IDIOMAS, ORIGEN_IA, RASGOS_FLEXION, RE_ETIQUETA, SIN_LETRAS_LATINAS,
    TIPOS_LEXICO,
)
from md import codigos_de, texto_valido


def hex_de_concepto(concepto, anotada, completa):
    """Hex de referencia de un concepto: el del color CSS o, si no lo hay, el del nombre de la lista completa."""
    for f in anotada:
        if f["nombre_ingles"] == concepto:
            return f["hex"]
    for f in completa:
        if f["nombre_ingles"].lower() == concepto:
            return f["hex"]
    return None


def hex_cotidiano_de_concepto(concepto, completa, anotada):
    """Hex del nombre de uso corriente (la entrada curada de la lista completa con el mismo nombre) o "" si no hay.

    No sustituye al hex de referencia: el color CSS `lime` es verde puro y `khaki` un amarillo pálido, y quien dice «lima» o
    «caqui» piensa en otro matiz. Se descarta (queda "") si la entrada es el hex de *otro* color CSS: en la lista completa
    `green` es #00FF00, que es `lime` de CSS, y eso no es un verde de uso corriente sino otro color con el mismo nombre.
    """
    for f in completa:
        if f["nombre_ingles"].lower() == concepto and f["curada"] == "x":
            de_otro = any(c["hex"] == f["hex"] and c["nombre_ingles"] != concepto for c in anotada)
            return "" if de_otro else f["hex"]
    return ""


def validar_lexico(filas, anotada, completa, errores):
    """El léxico básico: valida cada fila y que cada concepto tenga su lema en cada idioma donde aparece."""
    codigos = codigos_de(IDIOMAS)
    orden_tipo = {tipo: n for n, tipo in enumerate(TIPOS_LEXICO)}
    for concepto in CONCEPTOS:
        if hex_de_concepto(concepto, anotada, completa) is None:
            errores.append(f"lexico-basico.csv: el concepto {concepto!r} no está en colores.csv ni en nombres-completos.csv")
    vistos, lemas, presentes = set(), {}, set()
    claves = []
    for n, fila in enumerate(filas, start=2):
        concepto, idioma, forma, tipo, rasgos = (fila[c] for c in COLUMNAS_LEXICO)
        if concepto not in CONCEPTOS or idioma not in codigos or tipo not in TIPOS_LEXICO:
            errores.append(f"lexico-basico.csv línea {n}: concepto, idioma o tipo desconocido ({concepto}, {idioma}, {tipo})")
            continue
        claves.append((CONCEPTOS.index(concepto), codigos.index(idioma), orden_tipo[tipo]))
        if not texto_valido(forma, '|\n"', sin_espacios_sobrantes=True):
            errores.append(f"lexico-basico.csv línea {n}: forma vacía, con espacios sobrantes o con '|', comillas o saltos de línea")
        if idioma in SIN_LETRAS_LATINAS and re.search(r"[A-Za-z]", forma):
            errores.append(f"lexico-basico.csv línea {n}: letras latinas en {idioma}: {forma!r}")
        if tipo == "flexion" and rasgos not in RASGOS_FLEXION:
            errores.append(f"lexico-basico.csv línea {n}: rasgos de flexión no válidos: {rasgos!r}")
        if tipo == "lema" and rasgos not in ("", ORIGEN_IA):
            errores.append(f"lexico-basico.csv línea {n}: un lema no lleva rasgos (solo {ORIGEN_IA!r} si es una propuesta sin revisar)")
        if tipo in ("sinonimo", "variante") and rasgos and not RE_ETIQUETA.fullmatch(rasgos):
            errores.append(f"lexico-basico.csv línea {n}: etiqueta no válida: {rasgos!r}")
        clave = (concepto, idioma, forma, tipo, rasgos)
        if clave in vistos:
            errores.append(f"lexico-basico.csv línea {n}: fila repetida {clave}")
        vistos.add(clave)
        presentes.add((concepto, idioma))
        if tipo == "lema":
            if (concepto, idioma) in lemas:
                errores.append(f"lexico-basico.csv línea {n}: {concepto}/{idioma} tiene más de un lema")
            lemas[(concepto, idioma)] = forma
    for concepto, idioma in sorted(presentes, key=lambda par: (CONCEPTOS.index(par[0]), codigos.index(par[1]))):
        if (concepto, idioma) not in lemas:
            errores.append(f"lexico-basico.csv: {concepto}/{idioma} tiene formas pero no lema")
    faltan = [(c, i) for c in BASICOS for i in codigos if (c, i) not in lemas]
    if faltan:
        ejemplo = ", ".join(f"{c}/{i}" for c, i in faltan[:5])
        errores.append(f"lexico-basico.csv: faltan {len(faltan)} términos básicos (por ejemplo {ejemplo})")
    if claves != sorted(claves):
        errores.append("lexico-basico.csv: las filas deben ir ordenadas por concepto, idioma y tipo (lema, flexion, sinonimo, variante)")


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
