"""Motivos de «Realismo» (movimiento literario)."""
import math

from .trazos import H, TAU, W, onda


def ciudad(r, c1, c2, fondo):
    figs, ventanas = [], []
    x = 0.0
    while x < W:
        ancho, alto = r.uniform(50, 110), r.uniform(50, 160)
        figs.append(("rect", x, H - alto, ancho - 6, alto, c2 if r.random() < 0.35 else c1))
        for vx in range(int(x + 8), int(x + ancho - 14), 16):
            for vy in range(int(H - alto + 12), H - 14, 18):
                if r.random() < 0.5:
                    ventanas.append(("rect", vx, vy, 6, 8, fondo))
        x += ancho
    return figs + ventanas


def puente(r, c1, c2, fondo):
    figs = [("circle", r.uniform(150, 1250), r.uniform(40, 70), r.uniform(24, 36), c2)]
    agua = 150
    figs.append(("rect", 0, 88, W, agua - 88, c1))
    ancho = r.uniform(100, 150)
    x = -r.uniform(0, ancho)
    while x < W:
        cx = x + ancho / 2
        figs.append(("poly", [(cx + 0.4 * ancho * math.cos(math.pi * k / 12), agua - 38 * math.sin(math.pi * k / 12))
                              for k in range(13)], fondo))
        x += ancho
    figs.append(("rect", 0, 76, W, 3, c1))
    for px in range(0, W, 14):
        figs.append(("rect", px, 79, 3, 9, c1))
    for k in range(3):
        figs.append(("line", onda(162 + k * 14, 3, r.uniform(90, 160), r.uniform(0, TAU), 12),
                     c2 if k != 1 else c1, 2.5))
    return figs


def farolas(r, c1, c2, fondo):
    figs, ventanas = [], []
    x = 0.0
    while x < W:
        ancho, alto = r.uniform(60, 120), r.uniform(70, 125)
        figs.append(("rect", x, H - alto, ancho - 4, alto, c2))
        for vx in range(int(x + 8), int(x + ancho - 16), 18):
            for vy in range(int(H - alto + 10), H - 30, 22):
                if r.random() < 0.45:
                    ventanas.append(("rect", vx, vy, 7, 10, fondo))
        x += ancho
    figs += ventanas
    figs.append(("rect", 0, H - 16, W, 16, c1))
    paso = r.uniform(130, 190)
    x = r.uniform(30, paso)
    postes, lamparas, brillos = [], [], []
    while x < W:
        postes.append(("rect", x - 2, 56, 4, H - 16 - 56, c1))
        postes.append(("rect", x - 7, H - 30, 14, 14, c1))
        lamparas.append(("circle", x, 48, 10, fondo))
        brillos.append(("ring", x, 48, 10, c1, 3))
        brillos.append(("ring", x, 48, 22, c2, 2))
        x += paso
    return figs + postes + lamparas + brillos


def chimeneas(r, c1, c2, fondo):
    figs, humo = [], []
    x = 0.0
    while x < W:
        ancho, alto = r.uniform(90, 170), r.uniform(40, 70)
        figs.append(("rect", x, H - alto, ancho - 5, alto, c1))
        for k in range(int(ancho // 30)):
            figs.append(("poly", [(x + k * 30, H - alto), (x + k * 30, H - alto - 16), (x + k * 30 + 26, H - alto)], c1))
        if r.random() < 0.6:
            cx, ch = x + r.uniform(15, ancho - 20), r.uniform(55, 95)
            figs.append(("rect", cx, H - alto - ch, 12, ch, c1))
            fase = r.uniform(0, TAU)
            humo.append(("line", [(cx + 6 + 8 * math.sin(k / 1.6 + fase) + k * 3, H - alto - ch - k * 6)
                                  for k in range(8)], c2, 4))
        x += ancho
    return figs + humo


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "ciudad": ("Ciudad", ciudad),
    "puente": ("Puente", puente),
    "farolas": ("Farolas", farolas),
    "chimeneas": ("Chimeneas", chimeneas),
}
