"""Leer una tabla de vida del modelo log-cuadrático (la `l` que arma modelo.tabla): supervivencia a una edad y su inversa.

Solo biblioteca estándar.
"""
from modelo import EDADES

EDAD_MAXIMA = 110  # el último grupo de edad del modelo es 110+; más allá de ahí no se interpola


def supervivencia_en(l, edad):
    """Proporción de los recién nacidos que llega con vida a `edad` (0 a 110), por interpolación lineal entre los
    grupos de edad del modelo (se supone que las muertes se reparten parejo dentro de cada grupo)."""
    if not 0 <= edad <= EDAD_MAXIMA:
        raise ValueError(f"edad fuera de 0 a {EDAD_MAXIMA}: {edad}")
    for i in range(len(EDADES) - 1):
        if edad <= EDADES[i + 1]:
            fraccion = (edad - EDADES[i]) / (EDADES[i + 1] - EDADES[i])
            return l[i] + fraccion * (l[i + 1] - l[i])
    return l[-1]


def edad_de_supervivencia(l, objetivo):
    """La edad a la que la proporción de sobrevivientes baja a `objetivo` (0 < objetivo <= 1): inversa de
    `supervivencia_en`. Si el modelo no llega tan abajo, devuelve 110."""
    if not 0 < objetivo <= 1:
        raise ValueError(f"proporción fuera de (0, 1]: {objetivo}")
    for i in range(len(EDADES) - 1):
        if l[i + 1] <= objetivo <= l[i]:
            if l[i] == l[i + 1]:
                return float(EDADES[i])
            return EDADES[i] + (l[i] - objetivo) / (l[i] - l[i + 1]) * (EDADES[i + 1] - EDADES[i])
    return float(EDAD_MAXIMA)

