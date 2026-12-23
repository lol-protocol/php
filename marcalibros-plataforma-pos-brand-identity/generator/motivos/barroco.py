"""Motivos de «Barroco» (movimiento literario)."""
import math

from .trazos import H, TAU, W, espiral, flor, hoja


def ornamento(r, c1, c2, fondo):
    figs, anillos, puntos = [], [], []
    n = r.randint(5, 7)
    medallones = [((k + 0.5) * W / n + r.uniform(-25, 25), r.uniform(70, 130), r.uniform(30, 52)) for k in range(n)]
    for (x1, y1, r1), (x2, y2, r2) in zip(medallones, medallones[1:]):
        figs.append(("line", [(x1 + r1 + (x2 - r2 - x1 - r1) * t / 10,
                               y1 + (y2 - y1) * t / 10 + 16 * math.sin(math.pi * t / 10)) for t in range(11)], c2, 2.5))
    for cx, cy, radio in medallones:
        for k in range(r.randint(3, 4)):
            rad_k = radio - k * 8
            if rad_k < 5:
                break
            anillos.append(("ring", cx, cy, rad_k, c1 if k % 2 == 0 else c2, 3))
        puntos.append(("circle", cx, cy, 5, c1))
        for j in range(8):
            a = TAU * j / 8
            puntos.append(("circle", cx + (radio + 9) * math.cos(a), cy + (radio + 9) * math.sin(a), 2.4, c2))
    return figs + anillos + puntos


def volutas(r, c1, c2, fondo):
    figs, hojas, petalos, centros = [("line", [(0, 100), (W, 100)], c2, 2)], [], [], []
    paso = r.uniform(215, 250)
    x = paso / 2
    while x < W:
        for lado in (-1, 1):
            pts = espiral(x + lado * 52, 100, 44, 4, 2.6, math.pi if lado == 1 else 0.0, -lado, 36)
            figs.append(("line", pts, c1, 3))
            figs.append(("circle", pts[-1][0], pts[-1][1], 3.5, c1))
            hojas.append(hoja(x, 84, 34, 12, -math.pi / 2 + lado * 0.9, c2))
        p, c = flor(x, 62, 15, 5, c1, fondo)
        petalos += p
        centros.append(c)
        x += paso
    return figs + hojas + petalos + centros


def drapeado(r, c1, c2, fondo):
    figs, pliegues, borlas = [], [], []
    paso = r.uniform(120, 170)
    x0 = -r.uniform(0, paso)
    fondo_swag = r.uniform(42, 60)
    x = x0
    while x < W:
        arriba = [(x + paso * t / 12, 0) for t in range(13)]
        abajo = [(x + paso * t / 12, fondo_swag * math.sin(math.pi * t / 12)) for t in range(12, -1, -1)]
        figs.append(("poly", arriba + abajo, c1))
        for j in range(1, 7):
            u = j / 7
            yb = fondo_swag * math.sin(math.pi * u)
            xs = x + paso * u
            pliegues.append(("line", [(xs, yb), (xs + 5 * math.sin(u * 9), (yb + H) / 2), (xs - 3, H + 4)], c2, 3))
        borlas.append(("circle", x, 7, 6, c2))
        x += paso
    return figs + pliegues + borlas


def perlas(r, c1, c2, fondo):
    pequenas, grandes, borlas = [], [], []
    paso = r.uniform(150, 210)
    x0 = -r.uniform(0, paso)
    for cadena, (base, caida) in enumerate(((36, 40), (96, 46))):
        x = x0
        while x < W:
            for t in range(0, int(paso), 20):
                u = t / paso
                px, py = x + t, base + caida * math.sin(math.pi * u)
                (grandes if t % 80 == 0 else pequenas).append(("circle", px, py, 7 if t % 80 == 0 else 4.5,
                                                               c2 if t % 80 == 0 else c1))
            borlas.append(("poly", [(x, base + 4), (x - 5, base + 26), (x, base + 40), (x + 5, base + 26)], c2))
            x += paso
    return pequenas + grandes + borlas


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "ornamento": ("Ornamento", ornamento),
    "volutas": ("Volutas", volutas),
    "drapeado": ("Drapeado", drapeado),
    "perlas": ("Perlas", perlas),
}
