"""Cálculo de color para generar-tabla.py: sRGB a CIELAB y diferencia de color CIEDE2000.

Solo biblioteca estándar de Python. La fórmula sigue las notas de implementación de
Sharma, Wu y Dalal (2005), "The CIEDE2000 color-difference formula: Implementation
notes, supplementary test data, and mathematical observations", Color Research &
Application 30(1), 21-30. VECTORES_SHARMA son pares de su tabla de datos de prueba;
autoprueba() los comprueba y generar-tabla.py la corre antes de calcular nada.
"""
from math import atan2, cos, exp, hypot, pi, radians, sin, sqrt

from colorimetria_vectores import VECTORES_SHARMA

# Blanco de referencia D65 (2°) para pasar de XYZ a CIELAB.
_BLANCO = (0.95047, 1.0, 1.08883)


def hex_a_lab(color):
    """'#RRGGBB' (sRGB) a CIELAB (L, a, b) con iluminante D65."""
    r, g, b = (int(color[i:i + 2], 16) / 255 for i in (1, 3, 5))

    def lineal(c):
        return c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4

    r, g, b = lineal(r), lineal(g), lineal(b)
    x = 0.4124564 * r + 0.3575761 * g + 0.1804375 * b
    y = 0.2126729 * r + 0.7151522 * g + 0.0721750 * b
    z = 0.0193339 * r + 0.1191920 * g + 0.9503041 * b

    def f(t):
        return t ** (1 / 3) if t > 216 / 24389 else (24389 / 27 * t + 16) / 116

    fx, fy, fz = f(x / _BLANCO[0]), f(y / _BLANCO[1]), f(z / _BLANCO[2])
    return 116 * fy - 16, 500 * (fx - fy), 200 * (fy - fz)


# Las constantes de CIEDE2000, que las notas dan en grados, ya en radianes: la fórmula se calcula más de medio millón de veces.
_VUELTA = 2 * pi
_G6, _G25, _G30, _G63, _G275 = (radians(grados) for grados in (6, 25, 30, 63, 275))
_25_A_LA_7 = 25.0 ** 7


def ciede2000(lab1, lab2):
    """Diferencia de color CIEDE2000 (ΔE00) entre dos colores CIELAB. Los ángulos van en radianes."""
    l1, a1, b1 = lab1
    l2, a2, b2 = lab2
    cm7 = ((hypot(a1, b1) + hypot(a2, b2)) / 2) ** 7
    g = 0.5 * (1 - sqrt(cm7 / (cm7 + _25_A_LA_7)))
    a1p, a2p = (1 + g) * a1, (1 + g) * a2
    c1p, c2p = hypot(a1p, b1), hypot(a2p, b2)
    h1p, h2p = atan2(b1, a1p) % _VUELTA, atan2(b2, a2p) % _VUELTA  # un gris exacto da atan2(0, 0) = 0

    dl, dc = l2 - l1, c2p - c1p
    lpm, cpm = (l1 + l2) / 2, (c1p + c2p) / 2
    if c1p * c2p == 0:
        dh, hpm = 0.0, h1p + h2p
    else:
        dh, hpm = h2p - h1p, (h1p + h2p) / 2
        if abs(dh) > pi:  # el arco corto pasa por 0°
            dh += -_VUELTA if dh > 0 else _VUELTA
            hpm += pi if hpm < pi else -pi
    dh_grande = 2 * sqrt(c1p * c2p) * sin(dh / 2)

    t = 1 - 0.17 * cos(hpm - _G30) + 0.24 * cos(2 * hpm) + 0.32 * cos(3 * hpm + _G6) - 0.20 * cos(4 * hpm - _G63)
    dtheta = _G30 * exp(-(((hpm - _G275) / _G25) ** 2))
    cpm7 = cpm ** 7
    lpm50 = (lpm - 50) ** 2
    sl = 1 + 0.015 * lpm50 / sqrt(20 + lpm50)
    sc = 1 + 0.045 * cpm
    sh = 1 + 0.015 * cpm * t
    rt = -sin(2 * dtheta) * 2 * sqrt(cpm7 / (cpm7 + _25_A_LA_7))
    x, y = dc / sc, dh_grande / sh
    return sqrt((dl / sl) ** 2 + x ** 2 + y ** 2 + rt * x * y)


def autoprueba():
    """Devuelve la lista de vectores de Sharma et al. que no coinciden (vacía si todo está bien)."""
    return [
        (lab1, lab2, esperado, round(ciede2000(lab1, lab2), 4))
        for lab1, lab2, esperado in VECTORES_SHARMA
        if abs(ciede2000(lab1, lab2) - esperado) > 1e-4
    ]
