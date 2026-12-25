"""Validar niveles_lenguas.csv: cantidades, códigos y que el nivel salga de las palabras anotadas."""
import re

from listado.niveles import nivel_por_palabras
from listado.tablas.validacion_fila import RE_NUMERO, error_de_columnas, fuera_de_rango, repetidos

RE_CANTIDAD = re.compile(r"[0-9]+")
RE_CODIGOS = re.compile(r"[a-z]{3}( [a-z]{3})*")  # «zho cmn»: las tres letras de ISO 639-3


def errores_de_lengua(f):
    """Los de una fila con todas sus columnas, sin decir dónde."""
    web = f["paginas_web_pct"] or "0"
    if not (RE_CANTIDAD.fullmatch(f["palabras_anotadas"]) and RE_CANTIDAD.fullmatch(f["treebanks_ud"])
            and RE_NUMERO.fullmatch(web) and float(web) >= 0):
        return ["columnas numéricas no válidas"]
    errores = [fuera_de_rango("paginas_web_pct", web, 0, 100)]
    if not RE_CODIGOS.fullmatch(f["codigos"]):
        errores.append(f"codigos '{f['codigos']}' debe ser uno o más ISO 639-3 separados por un espacio")
    palabras = int(f["palabras_anotadas"])
    nivel = nivel_por_palabras(palabras)
    if f["nivel"] != str(nivel):
        errores.append(f"nivel {f['nivel']} debería ser {nivel} ({palabras} palabras anotadas)")
    return [e for e in errores if e]


def errores_de_lenguas(lenguas):
    errores = [f"niveles_lenguas.csv: lengua repetida «{lengua}»" for lengua in repetidos(f["lengua"] for _, f in lenguas)]
    for linea, f in lenguas:
        mal_formada = error_de_columnas("niveles_lenguas.csv", linea, f)
        errores += [mal_formada] if mal_formada else [
            f"niveles_lenguas.csv ({f['lengua']}): {e}" for e in errores_de_lengua(f)]
    return errores
