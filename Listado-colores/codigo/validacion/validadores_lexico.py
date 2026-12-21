"""Validación del léxico básico (lexico-basico.csv): formas, flexiones y colores a los que remiten."""
import re
from avisos import Avisos
from constantes import (
    BASICOS, COLUMNAS_LEXICO, CONCEPTOS, IDIOMAS, ORIGEN_IA, RASGOS_FLEXION, RE_ETIQUETA, SIN_LETRAS_LATINAS,
    TIPOS_LEXICO,
)
from md import codigos_de, exportables, texto_valido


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
    av = Avisos("lexico-basico.csv", errores)
    codigos = codigos_de(IDIOMAS)
    orden_tipo = {tipo: n for n, tipo in enumerate(TIPOS_LEXICO)}
    for concepto in CONCEPTOS:
        if hex_de_concepto(concepto, anotada, completa) is None:
            av.general(f"el concepto {concepto!r} no está en colores.csv ni en nombres-completos.csv")
    vistos, lemas, presentes = set(), {}, set()
    claves = []
    for n, fila in enumerate(filas, start=2):
        concepto, idioma, forma, tipo, rasgos = (fila[c] for c in COLUMNAS_LEXICO)
        if concepto not in CONCEPTOS or idioma not in codigos or tipo not in TIPOS_LEXICO:
            av.linea(n, f"concepto, idioma o tipo desconocido ({concepto}, {idioma}, {tipo})")
            continue
        claves.append((CONCEPTOS.index(concepto), codigos.index(idioma), orden_tipo[tipo]))
        if not texto_valido(forma, '|\n"', sin_espacios_sobrantes=True):
            av.linea(n, "forma vacía, con espacios sobrantes o con '|', comillas o saltos de línea")
        if idioma in SIN_LETRAS_LATINAS and re.search(r"[A-Za-z]", forma):
            av.linea(n, f"letras latinas en {idioma}: {forma!r}")
        if tipo == "flexion" and rasgos not in RASGOS_FLEXION:
            av.linea(n, f"rasgos de flexión no válidos: {rasgos!r}")
        if tipo == "lema" and rasgos not in ("", ORIGEN_IA):
            av.linea(n, f"un lema no lleva rasgos (solo {ORIGEN_IA!r} si es una propuesta sin revisar)")
        if tipo in ("sinonimo", "variante") and rasgos and not RE_ETIQUETA.fullmatch(rasgos):
            av.linea(n, f"etiqueta no válida: {rasgos!r}")
        clave = (concepto, idioma, forma, tipo, rasgos)
        av.repetido(vistos, clave, n, f"fila repetida {clave}")
        presentes.add((concepto, idioma))
        if tipo == "lema":
            if (concepto, idioma) in lemas:
                av.linea(n, f"{concepto}/{idioma} tiene más de un lema")
            lemas[(concepto, idioma)] = forma
    for concepto, idioma in sorted(presentes, key=lambda par: (CONCEPTOS.index(par[0]), codigos.index(par[1]))):
        if (concepto, idioma) not in lemas:
            av.general(f"{concepto}/{idioma} tiene formas pero no lema")
    av.faltan([(c, i) for c in BASICOS for i in codigos if (c, i) not in lemas], "términos básicos")
    av.orden(claves, "concepto, idioma y tipo (lema, flexion, sinonimo, variante)")


__all__ = exportables(globals(), __name__)  # lo definido aquí, no lo importado
