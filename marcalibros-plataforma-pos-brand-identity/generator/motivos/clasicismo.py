"""Motivos de «Clasicismo» (movimiento literario)."""
import math

from .trazos import H, TAU, W, hoja


def columnas(r, c1, c2, fondo):
    fustes, bordes = [], []
    espacio = r.uniform(150, 190)
    base = H - 14
    x = r.uniform(10, 60)
    while x + 44 < W:
        fustes.append(("rect", x + 8, 52, 28, base - 52 - 12, c2))
        bordes.append(("rect", x, 42, 44, 12, c1))
        bordes.append(("rect", x, base - 12, 44, 12, c1))
        x += espacio
    return fustes + bordes + [("rect", 0, 28, W, 8, c1), ("rect", 0, H - 6, W, 6, c1)]


def fronton(r, c1, c2, fondo):
    figs = []
    tw = r.uniform(380, 520)
    cx = r.uniform(tw / 2 + 40, W - tw / 2 - 40)
    x0 = cx - tw / 2
    if W - (cx + tw / 2) > cx - tw / 2:
        sol = r.uniform(cx + tw / 2 + 60, W - 40)
    else:
        sol = r.uniform(40, cx - tw / 2 - 60)
    figs.append(("circle", sol, r.uniform(50, 90), r.uniform(26, 38), c2))
    figs.append(("rect", x0 - 24, H - 9, tw + 48, 9, c1))
    figs.append(("rect", x0 - 12, H - 18, tw + 24, 9, c1))
    n = r.choice([6, 7, 8])
    for k in range(n):
        figs.append(("rect", x0 + k * (tw - 14) / (n - 1), 58, 14, H - 18 - 58, c1))
    figs.append(("rect", x0 - 8, 46, tw + 16, 12, c1))
    figs.append(("poly", [(x0 - 14, 46), (cx, 6), (x0 + tw + 14, 46)], c1))
    figs.append(("poly", [(x0 + 20, 41), (cx, 16), (x0 + tw - 20, 41)], fondo))
    return figs


def laurel(r, c1, c2, fondo):
    fase, lam, amp = r.uniform(0, TAU), r.uniform(380, 560), r.uniform(24, 40)

    def eje(x):
        return 100 + amp * math.sin(TAU * x / lam + fase)

    figs = [("line", [(x, eje(x)) for x in range(-10, W + 11, 14)], c1, 3)]
    h1, h2 = [], []
    x = 14.0
    while x < W:
        y = eje(x)
        pend = math.atan2(eje(x + 1) - eje(x - 1), 2)
        h1.append(hoja(x, y, r.uniform(28, 36), r.uniform(11, 14), pend - 0.75, c1))
        h2.append(hoja(x, y, r.uniform(28, 36), r.uniform(11, 14), pend + 0.75, c2))
        x += r.uniform(34, 42)
    return figs + h1 + h2


def meandro(r, c1, c2, fondo):
    a = 10
    figs = []
    for fila, color in enumerate((c1, c2, c1)):
        y0 = 12 + fila * (5 * a + 12)
        figs.append(("line", [(-10, y0 + 5 * a), (W + 10, y0 + 5 * a)], color, 4))
        x = r.uniform(-20, 0)
        while x < W:
            gancho = ((0, 5), (0, 0), (5, 0), (5, 4), (2, 4), (2, 2), (3, 2))
            figs.append(("line", [(x + gx * a, y0 + gy * a) for gx, gy in gancho], color, 4))
            x += 6 * a
    return figs


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "columnas": ("Columnas", columnas),
    "fronton": ("Frontón", fronton),
    "laurel": ("Laurel", laurel),
    "meandro": ("Meandro", meandro),
}
