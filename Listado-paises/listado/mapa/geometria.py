"""Geometría de los anillos: simplificarlos, medir su área y hallar su centro."""
import math

TOLERANCIA = 0.35  # Douglas-Peucker, en unidades del lienzo


def simplificar(puntos, tolerancia):
    """Douglas-Peucker iterativo."""
    if len(puntos) < 3:
        return puntos
    conservar = [False] * len(puntos)
    conservar[0] = conservar[-1] = True
    pila = [(0, len(puntos) - 1)]
    while pila:
        i, j = pila.pop()
        (x1, y1), (x2, y2) = puntos[i], puntos[j]
        largo = math.hypot(x2 - x1, y2 - y1) or 1e-12
        mayor, k_mayor = 0.0, None
        for k in range(i + 1, j):
            x0, y0 = puntos[k]
            d = abs((x2 - x1) * (y1 - y0) - (x1 - x0) * (y2 - y1)) / largo
            if d > mayor:
                mayor, k_mayor = d, k
        if k_mayor is not None and mayor > tolerancia:
            conservar[k_mayor] = True
            pila += [(i, k_mayor), (k_mayor, j)]
    return [p for p, c in zip(puntos, conservar) if c]


def area(anillo):
    return abs(sum(x1 * y2 - x2 * y1 for (x1, y1), (x2, y2) in zip(anillo, anillo[1:] + anillo[:1]))) / 2


def centro(anillo):
    xs, ys = [x for x, _ in anillo], [y for _, y in anillo]
    return (min(xs) + max(xs)) / 2, (min(ys) + max(ys)) / 2
