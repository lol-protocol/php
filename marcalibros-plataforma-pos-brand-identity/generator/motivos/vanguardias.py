"""Motivos de «Vanguardias» (movimiento literario)."""
import math

from .trazos import H, TAU, W, rect_girado


def geometria(r, c1, c2, fondo):
    figs = [("circle", r.uniform(150, 1250), r.uniform(30, 170), r.uniform(55, 90), c2)]
    for _ in range(r.randint(4, 6)):
        figs.append(rect_girado(r.uniform(0, W), r.uniform(60, 140), r.uniform(200, 380), r.uniform(16, 34),
                                r.choice([-1, 1]) * r.uniform(0.35, 0.8), c1))
    for _ in range(r.randint(3, 5)):
        cx, cy, t = r.uniform(60, W - 60), r.uniform(50, 150), r.uniform(26, 54)
        a = r.uniform(0, TAU)
        figs.append(("poly", [(cx + t * math.cos(a + k * TAU / 3), cy + t * math.sin(a + k * TAU / 3))
                              for k in range(3)], r.choice([c1, c2])))
    for _ in range(2):
        figs.append(("line", [(r.uniform(0, W), 0), (r.uniform(0, W), H)], c1, 2.5))
    return figs


def constructivista(r, c1, c2, fondo):
    ang = r.uniform(0.45, 0.75) * r.choice([-1, 1])
    n = r.randint(5, 8)
    figs = []
    for k in range(n):
        figs.append(rect_girado((k + 0.5) * W / n + r.uniform(-30, 30), 100, r.uniform(14, 44), 420, ang,
                                c1 if k % 2 == 0 else c2))
    cx = r.uniform(250, 1150)
    figs.append(("circle", cx, 100, r.uniform(40, 62), fondo))
    figs.append(("ring", cx, 100, r.uniform(48, 70), c1, 4))
    for _ in range(r.randint(4, 7)):
        figs.append(rect_girado(r.uniform(30, W - 30), r.uniform(30, 170), 16, 16, r.uniform(0, 1.5), c1))
    return figs


def caligrama(r, c1, c2, fondo):
    por_color = {c2: [], c1: []}
    n = r.randint(20, 26)
    for k in range(n):
        x, largo, y0 = (k + r.uniform(0.1, 0.9)) * W / n, r.uniform(60, 130), 0.0
        y0 = r.uniform(-10, H - largo * 0.6)
        color = c1 if r.random() < 0.7 else c2
        for j in range(int(largo // 14)):
            por_color[color].append(("circle", x + 0.34 * j * 14, y0 + 0.94 * j * 14, 3 if j % 3 == 0 else 2.2, color))
    return por_color[c2] + por_color[c1]


def collage(r, c1, c2, fondo):
    figs, sobre = [], []
    x = r.uniform(-20, 10)
    while x < W:
        ancho, alto = r.uniform(80, 220), r.uniform(60, 170)
        y = r.uniform(0, H - alto)
        color = r.choice([c1, c2, c1])
        figs.append(("rect", x, y, ancho, alto, color))
        if r.random() < 0.7:
            sobre.append(("rect", x + r.uniform(10, ancho * 0.5), y + r.uniform(8, alto * 0.5), ancho * 0.45,
                          alto * 0.45, c2 if color == c1 else c1))
        x += ancho * r.uniform(0.55, 0.9)
    tx, ty = r.uniform(100, W - 220), r.uniform(20, 90)
    for i in range(12):
        for j in range(7):
            sobre.append(("circle", tx + i * 10, ty + j * 10, 2.6, fondo))
    return figs + sobre


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "geometria": ("Geometría", geometria),
    "constructivista": ("Constructivista", constructivista),
    "caligrama": ("Caligrama", caligrama),
    "collage": ("Collage", collage),
}
