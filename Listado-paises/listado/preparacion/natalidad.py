"""La natalidad de un país año por año: Gapminder, Banco Mundial y, donde faltan, la fecundidad."""
from listado.poblacion.nacimientos import ANIO_FIN
from listado.preparacion.constantes import FACTOR_NATALIDAD


def natalidad_pais(tasas, fecundidad, bm=None):
    """{anio: nacimientos por mil} de un país, hasta ANIO_FIN.

    tasas son las de Gapminder; bm, las del Banco Mundial, que mandan en los años que tienen (desde
    1960; Palestina, desde 1990). Los años sin dato entre dos tasas se interpolan. Antes de la
    primera tasa, FACTOR_NATALIDAD x fecundidad. Después de la última, la última escalada por la
    fecundidad (tasa(t) = tasa(u) x TFR(t) / TFR(u)), o constante si falta la fecundidad. Sin ninguna
    tasa: FACTOR_NATALIDAD x fecundidad; sin fecundidad tampoco, vacío.
    """
    tasas = {**tasas, **(bm or {})}
    if not tasas:
        return {a: FACTOR_NATALIDAD * v for a, v in fecundidad.items() if a <= ANIO_FIN}
    primero = min(tasas)
    serie = {a: FACTOR_NATALIDAD * v for a, v in fecundidad.items() if a < primero}
    serie.update({a: v for a, v in tasas.items() if a <= ANIO_FIN})
    conocidos = sorted(tasas.items())
    for (a0, v0), (a1, v1) in zip(conocidos, conocidos[1:]):  # huecos: interpolación lineal
        for anio in range(a0 + 1, min(a1, ANIO_FIN + 1)):
            serie[anio] = v0 + (v1 - v0) * (anio - a0) / (a1 - a0)
    ultimo = max(tasas)
    for anio in range(ultimo + 1, ANIO_FIN + 1):
        if fecundidad.get(ultimo) and fecundidad.get(anio):
            serie[anio] = tasas[ultimo] * fecundidad[anio] / fecundidad[ultimo]
        else:
            serie[anio] = tasas[ultimo]
    return serie
