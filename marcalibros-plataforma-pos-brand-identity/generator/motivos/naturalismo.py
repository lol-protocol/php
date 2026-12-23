"""Motivos de «Naturalismo» (movimiento literario)."""
import math

from .trazos import H, TAU, W, elipse, hoja, onda


def bosque(r, c1, c2, fondo):
    figs = [("circle", r.uniform(200, 1200), 60, r.uniform(22, 34), c2)]
    for color, hmin, hmax in ((c2, 50, 110), (c1, 90, 170)):
        x = -20.0
        while x < W + 20:
            alto = r.uniform(hmin, hmax)
            ancho = alto * r.uniform(0.38, 0.5)
            figs.append(("poly", [(x + ancho / 2, H - alto), (x + ancho, H), (x, H)], color))
            x += ancho * r.uniform(0.6, 0.9)
    return figs


def juncos(r, c1, c2, fondo):
    agua = H - 30
    figs = [("rect", 0, agua, W, 30, c2)]
    tallos, espigas = [], []
    for _ in range(r.randint(34, 44)):
        x, alto, inc = r.uniform(0, W), r.uniform(70, 170), r.uniform(-25, 25)
        pts = [(x + inc * (t / 6) ** 2, agua - alto * t / 6) for t in range(7)]
        tallos.append(("line", pts, c1, 2.5))
        if r.random() < 0.45:
            ang = math.atan2(pts[5][1] - pts[4][1], pts[5][0] - pts[4][0])
            espigas.append(elipse(pts[5][0], pts[5][1], 11, 3.5, ang, c1, 8))
    for k in range(3):
        figs.append(("line", onda(agua + 8 + k * 8, 1.5, r.uniform(80, 140), r.uniform(0, TAU), 20), fondo, 2))
    return figs + tallos + espigas


def trigo(r, c1, c2, fondo):
    figs = [("circle", r.uniform(150, 1250), 66, r.uniform(28, 40), c2), ("rect", 0, 140, W, 60, c2)]
    for y0, color, hmin, hmax in ((150, c2, 40, 80), (H + 6, c1, 60, 115)):
        tallos, granos = [], []
        x = r.uniform(0, 12)
        while x < W:
            alto, inc = r.uniform(hmin, hmax), r.uniform(-12, 12)
            punta = (x + inc, y0 - alto)
            tallos.append(("line", [(x, y0), (x + inc * 0.3, y0 - alto * 0.5), punta], color, 2))
            granos.append(hoja(punta[0], punta[1] + 18, 24, 8, -math.pi / 2 + inc / 90, color, 2))
            x += r.uniform(24, 32)
        figs += tallos + granos
    return figs


def rio(r, c1, c2, fondo):
    fase, amp, lam = r.uniform(0, TAU), r.uniform(35, 55), r.uniform(380, 560)
    ancho = r.uniform(26, 38)

    def eje(x):
        return 100 + amp * math.sin(TAU * x / lam + fase)

    sup = [(x, eje(x) - ancho / 2) for x in range(-20, W + 21, 20)]
    inf = [(x, eje(x) + ancho / 2) for x in range(W + 20, -21, -20)]
    figs = [("poly", sup + inf, c2)]
    x = 10
    while x < W:
        lado = r.choice([-1, 1])
        figs.append(("circle", x, eje(x) + lado * (ancho / 2 + r.uniform(14, 55)), r.uniform(5, 11), c1))
        x += r.randint(22, 32)
    return figs


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "bosque": ("Bosque", bosque),
    "juncos": ("Juncos", juncos),
    "trigo": ("Trigo", trigo),
    "rio": ("Río", rio),
}
