"""Ajustar el modelo log-cuadrático a una mortalidad de 0 a 5 años y una esperanza de vida al nacer: el k, el perfil y las
esperanzas por edad. La tabla en sí (coeficientes y `tabla`) está en modelo.py.

Solo biblioteca estándar.
"""
from modelo import EDADES, RAIZ_K, tabla


def resolver_k(q5, e0, sexo="T"):
    """El k para el que la tabla del modelo tiene esperanza de vida al nacer `e0`, o None si no existe en
    (-10, 10): una e0 y una 5q0 que el modelo no puede cuadrar a la vez."""
    def f(k):
        return tabla(q5, k, sexo)[1][0] - e0

    bajo, alto = RAIZ_K
    if not f(bajo) > 0 > f(alto):
        return None
    for _ in range(50):
        medio = (bajo + alto) / 2
        if f(medio) > 0:
            bajo = medio
        else:
            alto = medio
    return (bajo + alto) / 2


def perfil(q5_por_mil, e0, sexo="T"):
    """(lx, e): proporción de sobrevivientes y esperanza restante en los 24 grupos de edad (lx(0) = 1) para esa mortalidad
    de 0 a 5 años (por mil) y esa esperanza al nacer, o None si el modelo no puede cuadrarlas."""
    q5 = q5_por_mil / 1000.0
    if not 0 < q5 < 1:
        return None
    k = resolver_k(q5, e0, sexo)
    return None if k is None else tabla(q5, k, sexo)


def esperanzas_por_edad(q5_por_mil, e0, edades, sexo="T"):
    """{edad: (esperanza restante, probabilidad de llegar a esa edad)} del modelo para esa mortalidad de 0 a 5
    años (por mil) y esa esperanza al nacer; None si el modelo no las puede cuadrar. `edades` son grupos de edad
    del modelo (5, 10, 15 … 105). `sexo` elige los coeficientes (T, F o M)."""
    resultado = perfil(q5_por_mil, e0, sexo)
    if resultado is None:
        return None
    lx, e = resultado
    return {edad: (e[EDADES.index(edad)], lx[EDADES.index(edad)]) for edad in edades}
