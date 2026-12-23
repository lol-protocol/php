"""Cuántas personas nacen: N = suma de P(t) x b(t), con P interpolada entre los puntos de la serie larga."""
import bisect

ANIO_FIN = 2025
# Natalidad sin dato del país, por épocas, según el Population Reference Bureau («How Many People
# Have Ever Lived on Earth?»): (año en que termina la época, tasa). Desde 1750, NATALIDAD_DESDE_1750.
EPOCAS = [(1, 0.080), (1650, 0.060), (1750, 0.050)]
NATALIDAD_DESDE_1750 = 0.040


def natalidad_por_epoca(t):
    for fin, tasa in EPOCAS:
        if t < fin:
            return tasa
    return NATALIDAD_DESDE_1750


def poblacion_en(anios, pobs, t):
    """P(t) según la regla de la cabecera de historia_poblacion.py."""
    if t < anios[0]:
        return 0.0
    if t >= anios[-1]:
        return pobs[-1]
    i = bisect.bisect_right(anios, t) - 1
    a0, a1, p0, p1 = anios[i], anios[i + 1], pobs[i], pobs[i + 1]
    w = (t - a0) / (a1 - a0)
    if p0 > 0 and p1 > 0:
        return p0 * (p1 / p0) ** w
    return p0 + (p1 - p0) * w


def nacimientos(puntos, natal, epoca=natalidad_por_epoca):
    """N central: suma de P(t) x b(t) desde el primer punto hasta ANIO_FIN.

    Recorre los tramos entre puntos en orden, sin buscar el tramo de cada año: da los mismos P(t)
    que poblacion_en, sumados en el mismo orden, así que el resultado es idéntico.
    """
    def tasa(t):
        return natal[t] if t in natal else epoca(t)

    total = 0.0
    tramos = [(a0, p0, a1, p1) for (a0, p0), (a1, p1) in zip(puntos, puntos[1:])]
    for a0, p0, a1, p1 in tramos:
        geometrica = p0 > 0 and p1 > 0
        for t in range(a0, min(a1, ANIO_FIN + 1)):
            w = (t - a0) / (a1 - a0)
            p = p0 * (p1 / p0) ** w if geometrica else p0 + (p1 - p0) * w
            if p:
                total += p * tasa(t)
    ultimo, p = puntos[-1]
    if p:
        total += p * sum(tasa(t) for t in range(ultimo, ANIO_FIN + 1))
    return total
