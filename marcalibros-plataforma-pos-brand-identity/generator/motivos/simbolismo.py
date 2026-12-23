"""Motivos de «Simbolismo» (movimiento literario)."""
import math

from .trazos import H, W, estrella, hoja


def luna(r, c1, c2, fondo):
    cx, cy, rad = r.uniform(180, W - 180), r.uniform(60, 110), r.uniform(42, 58)
    figs = [("circle", cx, cy, rad, c1), ("circle", cx + rad * 0.45, cy - rad * 0.2, rad * 0.9, fondo)]
    for _ in range(r.randint(14, 22)):
        x, y = r.uniform(0, W), r.uniform(0, H * 0.9)
        if abs(x - cx) < rad * 2 and abs(y - cy) < rad * 2:
            continue
        figs.append(estrella(x, y, r.uniform(3, 7), c2))
    for k in range(3):
        x = r.uniform(0, W - 400)
        figs.append(("line", [(x, 160 + k * 12), (x + r.uniform(200, 500), 160 + k * 12)], c2, 3))
    return figs


def reflejo_lunar(r, c1, c2, fondo):
    cx, cy, R = r.uniform(300, 1100), 52, r.uniform(26, 36)
    figs = [("circle", cx, cy, R, c1)]
    for _ in range(r.randint(16, 24)):
        figs.append(estrella(r.uniform(0, W), r.uniform(8, 88), r.uniform(2.5, 5), c2))
    figs.append(("rect", 0, 100, W, 3, c1))
    x = 0.0
    while x < W:
        ancho = r.uniform(60, 160)
        figs.append(("poly", [(x, 100), (x + ancho * 0.5, 100 - r.uniform(6, 16)), (x + ancho, 100)], c1))
        x += ancho
    for j in range(8):
        ancho = 2 * R * (1 - j / 10) * r.uniform(0.8, 1.1)
        figs.append(("rect", cx - ancho / 2 + r.uniform(-6, 6), 112 + j * 10, ancho, 4, c1))
    return figs


def constelaciones(r, c1, c2, fondo):
    lineas, estrellas = [], []
    grupos = r.randint(4, 6)
    for g in range(grupos):
        cx, cy = (g + 0.5) * W / grupos, r.uniform(70, 130)
        pts = sorted((cx + r.uniform(-90, 90), cy + r.uniform(-60, 60)) for _ in range(r.randint(4, 7)))
        lineas.append(("line", pts, c2, 1.5))
        for x, y in pts:
            estrellas.append(estrella(x, y, r.uniform(5, 10), c1))
    polvo = [("circle", r.uniform(0, W), r.uniform(0, H), 1.3, c2) for _ in range(r.randint(30, 45))]
    return lineas + polvo + estrellas


def lirio(r, c1, c2, fondo):
    figs = [("circle", r.uniform(300, 1100), 100, r.uniform(55, 75), c2)]
    tallos, hojas, p1, p2 = [], [], [], []
    n = r.randint(5, 8)
    for k in range(n):
        x = (k + r.uniform(0.2, 0.8)) * W / n
        top = (x + r.uniform(-30, 30), r.uniform(50, 100))
        medio = (x + (top[0] - x) * 0.2 + r.uniform(-14, 14), (H + top[1]) / 2)
        tallos.append(("line", [(x, H + 4), medio, top], c1, 3))
        hojas.append(hoja(x, H - 10, r.uniform(55, 80), 13, -math.pi / 2 + r.choice([-1, 1]) * r.uniform(0.3, 0.7), c1))
        for da in (-0.6, 0, 0.6):
            p1.append(hoja(top[0], top[1], r.uniform(36, 46), 14, -math.pi / 2 + da, c1))
        for da in (-1.1, 1.1):
            p2.append(hoja(top[0], top[1], 28, 11, -math.pi / 2 + da, c2))
    return figs + tallos + hojas + p2 + p1


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "luna": ("Luna", luna),
    "reflejo_lunar": ("Reflejo lunar", reflejo_lunar),
    "constelaciones": ("Constelaciones", constelaciones),
    "lirio": ("Lirio", lirio),
}
