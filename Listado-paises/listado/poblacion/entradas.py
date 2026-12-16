"""Lectura de los archivos de entrada del cálculo: serie larga, natalidad y ajuste de América."""
from collections import Counter

from listado.comun import filas_csv


def cargar_puntos(ruta):
    """codigo -> [(anio, poblacion), ...] ordenado por año. Falla si un año se repite."""
    puntos = {}
    for fila in filas_csv(ruta):
        puntos.setdefault(fila["codigo"], []).append((int(fila["anio"]), float(fila["poblacion"])))
    for codigo, lista in puntos.items():
        lista.sort()
        repetidos = sorted(a for a, n in Counter(a for a, _ in lista).items() if n > 1)
        if repetidos:
            raise ValueError(f"{codigo}: años repetidos en poblacion_larga.csv: {repetidos[:5]}")
    return puntos


def cargar_natalidad(ruta):
    """codigo -> {anio: nacimientos por persona}."""
    tasas = {}
    if not ruta.exists():
        return tasas
    for fila in filas_csv(ruta):
        tasas.setdefault(fila["codigo"], {})[int(fila["anio"])] = float(fila["tasa_por_mil"]) / 1000
    return tasas


def cargar_ajuste(ruta):
    """codigo -> (hasta, factor) de ajuste_america.csv; vacío si no existe."""
    if not ruta.exists():
        return {}
    return {f["codigo"]: (int(f["hasta"]), float(f["factor"])) for f in filas_csv(ruta)}
