"""Motivos de «Romanticismo» (movimiento literario)."""
import math

from .trazos import H, TAU, W, espejar, onda


def amanecer(r, c1, c2, fondo):
    figs = [("circle", r.uniform(300, 1100), H * 0.62, r.uniform(40, 70), c1)]
    for alto_rel, color in ((0.45, c2), (0.25, c1)):
        fase = r.uniform(0, TAU)
        amp = r.uniform(10, 22)
        pts = [(0, H)]
        for x in range(0, W + 1, 20):
            pts.append((x, H * (1 - alto_rel) + amp * math.sin(x / 180 + fase) + 8 * math.sin(x / 67 + 2 * fase)))
        pts.append((W, H))
        figs.append(("poly", pts, color))
    return figs


def arbol_solitario(r, c1, c2, fondo):
    figs = [("circle", r.uniform(200, 1200), r.uniform(55, 90), r.uniform(26, 42), c2)]
    fase = r.uniform(0, TAU)
    figs.append(("poly", [(0, H)] + [(x, 146 + 14 * math.sin(x / 230 + fase)) for x in range(0, W + 1, 20)] + [(W, H)], c2))
    cx = r.uniform(250, 1150)

    def suelo(x):
        return 168 - 34 * math.exp(-((x - cx) / 240) ** 2) + 5 * math.sin(x / 90 + fase)

    figs.append(("poly", [(0, H)] + [(x, suelo(x)) for x in range(0, W + 1, 20)] + [(W, H)], c1))
    y0 = suelo(cx)
    alto = r.uniform(46, 70)
    figs.append(("rect", cx - 3, y0 - alto, 6, alto + 4, c1))
    for _ in range(r.randint(5, 7)):
        figs.append(("circle", cx + r.uniform(-26, 26), y0 - alto - r.uniform(0, 22), r.uniform(15, 24), c1))
    for _ in range(3):
        bx, by = r.uniform(80, W - 80), r.uniform(25, 85)
        figs.append(("line", [(bx - 9, by - 5), (bx, by), (bx + 9, by - 5)], c1, 2.2))
    return figs


def nubes(r, c1, c2, fondo):
    figs = [("circle", r.uniform(250, 1150), 108, r.uniform(34, 52), c1)]
    for y0, color, rmin, rmax in ((138, c2, 16, 30), (176, c1, 20, 36)):
        x = -30.0
        while x < W + 40:
            rad = r.uniform(rmin, rmax)
            figs.append(("circle", x, y0 - r.uniform(0, 12), rad, color))
            x += rad * r.uniform(0.9, 1.4)
        figs.append(("rect", 0, y0, W, H - y0, color))
    for _ in range(r.randint(5, 8)):
        x, y, largo = r.uniform(0, W - 150), r.uniform(18, 90), r.uniform(70, 220)
        figs.append(("line", [(x, y), (x + largo, y)], r.choice([c1, c2]), 3))
    return figs


def acantilado_mar(r, c1, c2, fondo):
    figs = [("circle", r.uniform(500, 1250), r.uniform(45, 85), r.uniform(26, 38), c2)]
    for k in range(4):
        figs.append(("line", onda(126 + k * 20, 4, r.uniform(120, 200), r.uniform(0, TAU), 16),
                     c2 if k % 2 == 0 else c1, 2.5))
    cw = r.uniform(300, 520)
    pts = [(0, H)]
    for x in range(0, int(cw) + 1, 20):
        pts.append((x, 50 + ((x / cw) ** 1.6) * (H - 50) + r.uniform(-6, 6)))
    pts.append((int(cw), H))
    figs.append(("poly", pts, c1))
    fx = 60
    yf = 50 + ((fx / cw) ** 1.6) * (H - 50) - 4
    figs.append(("poly", [(fx - 9, yf), (fx + 9, yf), (fx + 5, yf - 46), (fx - 5, yf - 46)], c1))
    figs.append(("poly", [(fx - 8, yf - 46), (fx, yf - 60), (fx + 8, yf - 46)], c1))
    figs.append(("circle", fx, yf - 52, 6, c2))
    return espejar(figs) if r.random() < 0.5 else figs


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "amanecer": ("Amanecer", amanecer),
    "arbol_solitario": ("Árbol solitario", arbol_solitario),
    "nubes": ("Nubes", nubes),
    "acantilado_mar": ("Acantilado y mar", acantilado_mar),
}
