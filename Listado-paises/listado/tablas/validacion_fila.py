"""Lo que comparten las validaciones: dónde está cada error, las columnas y los números de una fila."""
import math
import re
from collections import Counter

from listado.tablas.columnas import ESCALA

# Cifras normales y punto decimal: float() lee también «4_2.6», « 42.6», «1e3» o cifras de otros alfabetos.
RE_NUMERO = re.compile(r"-?[0-9]+(\.[0-9]+)?")


def donde(nombre, linea, fila):
    """«paises.csv línea 12 (AR)», con lo que empieza cada mensaje de error."""
    return f"{nombre} línea {linea} ({fila.get('codigo')})"


def repetidos(valores):
    """Los valores que salen más de una vez. Sin los None: son de filas cortadas, que informa error_de_columnas."""
    return sorted(v for v, n in Counter(valores).items() if n > 1 and v is not None)


def fuera_de_rango(campo, valor, minimo, maximo):
    """El error de un número, escrito como texto, que no está entre los dos; None si lo está."""
    return None if minimo <= float(valor) <= maximo else f"{campo} fuera de {minimo}–{maximo}: {valor}"


def error_de_columnas(nombre, linea, fila):
    """El error de una fila con columnas de más o de menos (una coma suelta), o None si está bien."""
    if None in fila or any(v is None for v in fila.values()):
        return f"{nombre} línea {linea}: número de columnas distinto del encabezado"
    return None


def error_de_numero(texto):
    """Por qué no vale el texto de una columna numérica («no es numérico»…), o None si está bien o vacío."""
    if not texto:
        return None
    try:
        valor = float(texto)
    except ValueError:
        return "no es numérico"
    if not math.isfinite(valor):
        return "no es un número finito"
    if valor < 0:
        return "no puede ser negativo"
    return None if RE_NUMERO.fullmatch(texto) else "no es numérico"


def errores_de_fila(nombre, linea, fila, escalas, numericas):
    mal_formada = error_de_columnas(nombre, linea, fila)
    if mal_formada:
        return [mal_formada]
    errores = []
    if not re.fullmatch("[A-Z]{2}", fila["codigo"]):
        errores.append("codigo debe tener 2 letras mayúsculas (ISO 3166-1 alfa-2)")
    errores += [f"{campo} debe ser un entero de 1 a 5, es '{fila[campo]}'" for campo in escalas if fila[campo] not in ESCALA]
    errores += [f"{campo} {error}: '{fila[campo]}'" for campo in numericas if (error := error_de_numero(fila[campo]))]
    return [f"{donde(nombre, linea, fila)}: {e}" for e in errores]
