"""Lectura de los CSV con su encabezado verificado, y validación de cada fila."""
import math
import sys
from collections import Counter

from listado.comun import filas_csv, leer_csv
from listado.rutas import RUTAS
from listado.tablas.columnas import ESCALA
from listado.tablas.formato import numero


def leer(ruta, columnas):
    encabezado, filas = leer_csv(ruta)
    if encabezado != columnas:
        sys.exit(f"Encabezado inesperado en {ruta.name}: {encabezado}")
    return list(enumerate(filas, start=2))


def anios_tipicos(ruta=RUTAS.datos_detalle):
    """columna -> año más frecuente en datos_detalle.csv: el que vale para casi todos los países.

    Los encabezados lo usan en vez de repetir los años de preparar_datos.py.
    """
    por_columna = {}
    for f in filas_csv(ruta):
        por_columna.setdefault(f["columna"], Counter())[f["anio"]] += 1
    return {columna: int(cuenta.most_common(1)[0][0]) for columna, cuenta in por_columna.items()}


def error_de_columnas(nombre, linea, fila):
    """El error de una fila con columnas de más o de menos (una coma suelta), o None si está bien."""
    if None in fila or any(v is None for v in fila.values()):
        return f"{nombre} línea {linea}: número de columnas distinto del encabezado"
    return None


def errores_de(nombre, linea, fila, escalas, numericas):
    mal_formada = error_de_columnas(nombre, linea, fila)
    if mal_formada:
        return [mal_formada]
    errs = []
    if len(fila["codigo"]) != 2:
        errs.append("codigo debe tener 2 letras (ISO 3166-1 alfa-2)")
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
    return [f"{nombre} línea {linea} ({fila['codigo']}): {e}" for e in errs]



def leer_banda(ruta):
    """codigo -> (mínimo, máximo) de nacidos en millones, de la banda de poblacion_historica_detalle.csv."""
    if not ruta.exists():
        return {}
    return {f["codigo"]: (numero(f["minimo_millones"]), numero(f["maximo_millones"])) for f in filas_csv(ruta)}
