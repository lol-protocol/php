"""Validar una fila de cualquiera de los CSV: que tenga todas sus columnas y que los números lo sean."""
import math
import re

from listado.tablas.columnas import ESCALA


# Cifras normales y punto decimal: float() lee también «4_2.6», « 42.6», «1e3» o cifras de otros alfabetos.
RE_NUMERO = re.compile(r"-?[0-9]+(\.[0-9]+)?")


def donde(nombre, linea, fila):
    """«paises.csv línea 12 (AR)», con lo que empieza cada mensaje de error."""
    return f"{nombre} línea {linea} ({fila.get('codigo')})"


def error_de_columnas(nombre, linea, fila):
    """El error de una fila con columnas de más o de menos (una coma suelta), o None si está bien."""
    if None in fila or any(v is None for v in fila.values()):
        return f"{nombre} línea {linea}: número de columnas distinto del encabezado"
    return None


def errores_de_fila(nombre, linea, fila, escalas, numericas):
    mal_formada = error_de_columnas(nombre, linea, fila)
    if mal_formada:
        return [mal_formada]
    errs = []
    if not re.fullmatch("[A-Z]{2}", fila["codigo"]):
        errs.append("codigo debe tener 2 letras mayúsculas (ISO 3166-1 alfa-2)")
    for campo in escalas:
        if fila[campo] not in ESCALA:
            errs.append(f"{campo} debe ser un entero de 1 a 5, es '{fila[campo]}'")
    for campo in numericas:
        if fila[campo]:
            try:
                valor = float(fila[campo])
            except ValueError:
                errs.append(f"{campo} no es numérico: '{fila[campo]}'")
                continue
            if not math.isfinite(valor):
                errs.append(f"{campo} no es un número finito: '{fila[campo]}'")
            elif valor < 0:
                errs.append(f"{campo} no puede ser negativo: '{fila[campo]}'")
            elif not RE_NUMERO.fullmatch(fila[campo]):
                errs.append(f"{campo} no es numérico: '{fila[campo]}'")
    return [f"{donde(nombre, linea, fila)}: {e}" for e in errs]
