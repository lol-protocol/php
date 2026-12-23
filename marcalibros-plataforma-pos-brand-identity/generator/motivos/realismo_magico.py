"""Motivos de «Realismo mágico» (movimiento literario)."""
import math

from .trazos import H, TAU, W, espiral, flor, hoja, mariposa


def espiral_magica(r, c1, c2, fondo):
    figs = [("line", [(x, H - 22 + 7 * math.sin(x / 90)) for x in range(-10, W + 11, 14)], c2, 2.5)]
    n = r.randint(3, 4)
    for k in range(n):
        cx, cy = (k + r.uniform(0.3, 0.7)) * W / n, r.uniform(85, 112)
        figs.append(("line", espiral(cx, cy, 2, r.uniform(48, 72), r.uniform(3.2, 4.2), r.uniform(0, TAU),
                                     r.choice([-1, 1]), 48), c1 if k % 2 == 0 else c2, 2.5))
    for _ in range(r.randint(6, 10)):
        figs.append(("circle", r.uniform(0, W), r.uniform(10, 170), r.uniform(2, 3.5), c2))
    return figs


def mariposas(r, c1, c2, fondo):
    fase, lam = r.uniform(0, TAU), r.uniform(500, 800)

    def senda(x):
        return 100 + 45 * math.sin(TAU * x / lam + fase)

    figs = [("circle", x, senda(x), 1.6, c2) for x in range(0, W, 24)]
    n = r.randint(8, 11)
    for k in range(n):
        x = (k + 0.5) * W / n
        figs += mariposa(x, senda(x) + r.uniform(-28, 28), r.uniform(11, 26), r.uniform(-0.9, 0.9),
                         c2 if r.random() < 0.6 else c1, c1)
    return figs


def flores_cayendo(r, c1, c2, fondo):
    p1, p2, centros = [], [], []
    for _ in range(r.randint(26, 32)):
        color = c1 if r.random() < 0.55 else c2
        p, c = flor(r.uniform(10, W - 10), r.uniform(10, H - 10), r.uniform(8, 17), 5, color, fondo, r.uniform(0, TAU))
        (p1 if color == c1 else p2).extend(p)
        centros.append(c)
    return p2 + p1 + centros


def selva(r, c1, c2, fondo):
    figs = [("circle", r.uniform(300, 1100), r.uniform(60, 100), r.uniform(40, 60), c2)]
    nervios, h1, h2 = [], [], []
    for k in range(r.randint(6, 9)):
        bx = (k + r.uniform(0.2, 0.8)) * W / 8
        by = H + 8
        ang = -math.pi / 2 + r.uniform(-0.85, 0.85)
        largo = r.uniform(110, 175)
        nervios.append(("line", [(bx, by), (bx + largo * math.cos(ang), by + largo * math.sin(ang))], c1, 2.5))
        for j in range(1, 6):
            t = 0.2 + 0.78 * j / 5
            px, py = bx + largo * t * math.cos(ang), by + largo * t * math.sin(ang)
            ll = 34 * (1 - 0.55 * t) + 8
            h1.append(hoja(px, py, ll, 7, ang - 1.0, c1))
            h2.append(hoja(px, py, ll, 7, ang + 1.0, c2))
    return figs + nervios + h1 + h2


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "espiral": ("Espiral", espiral_magica),
    "mariposas": ("Mariposas", mariposas),
    "flores_cayendo": ("Flores cayendo", flores_cayendo),
    "selva": ("Selva", selva),
}
