"""Motivos de «Modernismo hispanoamericano» (movimiento literario)."""
import math

from .trazos import H, TAU, W, flor, hoja, onda


def ondas(r, c1, c2, fondo):
    figs = []
    n = r.randint(4, 6)
    for i in range(n):
        figs.append(("line", onda(H * (0.15 + 0.7 * i / max(n - 1, 1)), r.uniform(6, 16), r.uniform(220, 420),
                                  r.uniform(0, TAU)), c1 if i % 2 == 0 else c2, 3))
    return figs


def ondas_concentricas(r, c1, c2, fondo):
    figs = []
    n = r.randint(3, 5)
    for k in range(n):
        cx, cy = (k + 0.5) * W / n + r.uniform(-60, 60), r.uniform(60, 140)
        color = c1 if k % 2 == 0 else c2
        paso = r.uniform(14, 18)
        for j in range(1, r.randint(6, 9)):
            figs.append(("ring", cx, cy, j * paso, color, 2.2))
    return figs


def nouveau(r, c1, c2, fondo):
    fase, lam, amp = r.uniform(0, TAU), r.uniform(300, 420), r.uniform(35, 55)

    def eje(x):
        return 100 + amp * math.sin(TAU * x / lam + fase)

    figs = [("line", [(x, eje(x)) for x in range(-10, W + 11, 10)], c1, 3.5)]
    hojas, petalos, centros = [], [], []
    x = r.uniform(40, 120)
    while x < W - 30:
        y = eje(x)
        lado = -1 if math.sin(TAU * x / lam + fase) > 0 else 1
        largo = r.uniform(34, 56)
        figs.append(("line", [(x, y), (x + 8, y + lado * largo)], c1, 2.5))
        p, c = flor(x + 8, y + lado * largo, r.uniform(9, 14), 5, c2, fondo, r.uniform(0, TAU))
        petalos += p
        centros.append(c)
        hojas.append(hoja(x, y, 26, 11, (-math.pi / 2 if lado == -1 else math.pi / 2) + r.uniform(0.6, 1.2), c1))
        x += r.uniform(70, 110)
    return figs + hojas + petalos + centros


def mosaico(r, c1, c2, fondo):
    a = r.choice([26, 30, 36])
    b = a * r.uniform(1.15, 1.45)
    desfase = r.randrange(3)
    l1, l2, puntos = [], [], []
    for j in range(-1, int(H / b) + 2):
        for i in range(-1, W // (2 * a) + 2):
            cx, cy = i * 2 * a + (j % 2) * a, j * b
            k = (i + j + desfase) % 3
            if k == 2:
                if r.random() < 0.5:
                    puntos.append(("circle", cx, cy, a * 0.16, c2))
                continue
            pts = [(cx, cy - b * 0.86), (cx + a * 0.86, cy), (cx, cy + b * 0.86), (cx - a * 0.86, cy)]
            (l1 if k == 0 else l2).append(("poly", pts, c1 if k == 0 else c2))
    return l1 + l2 + puntos


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "ondas": ("Ondas", ondas),
    "ondas_concentricas": ("Ondas concéntricas", ondas_concentricas),
    "nouveau": ("Art nouveau", nouveau),
    "mosaico": ("Mosaico", mosaico),
}
