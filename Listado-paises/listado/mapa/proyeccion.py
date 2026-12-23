"""Proyección Equal Earth (Šavrič, Patterson y Jenny, 2018), en un lienzo de ANCHO de ancho."""
import math

ANCHO = 1000
A1, A2, A3, A4 = 1.340264, -0.081106, 0.000893, 0.003796
M = math.sqrt(3) / 2
ESCALA_LIENZO = ANCHO / (2 * 2.7064)  # x máximo de Equal Earth en el ecuador, ±180°


def proyectar(lon, lat):
    lam, theta = math.radians(lon), math.asin(M * math.sin(math.radians(lat)))
    t2 = theta * theta
    t6 = t2 * t2 * t2
    x = lam * math.cos(theta) / (M * (A1 + 3 * A2 * t2 + t6 * (7 * A3 + 9 * A4 * t2)))
    y = theta * (A1 + A2 * t2 + t6 * (A3 + A4 * t2))
    return ANCHO / 2 + ESCALA_LIENZO * x, -ESCALA_LIENZO * y
