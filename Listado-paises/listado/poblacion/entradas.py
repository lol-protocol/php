"""Lectura de los archivos de entrada del cálculo: serie larga, natalidad y ajuste de América."""
from collections import Counter

from listado.comun import filas_csv, serie_por_clave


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
    """codigo -> {anio: nacimientos por persona}; vacío si no existe."""
    return serie_por_clave(filas_csv(ruta, opcional=True), lambda f: f["codigo"], lambda f: f["anio"],
                           lambda f: f["tasa_por_mil"], lambda tasa: float(tasa) / 1000)


def cargar_ajuste(ruta):
    """codigo -> (hasta, factor) de ajuste_america.csv; vacío si no existe."""
    return {f["codigo"]: (int(f["hasta"]), float(f["factor"])) for f in filas_csv(ruta, opcional=True)}
