"""Motivos de «Poesía» (tipo de texto)."""
import math

from .trazos import W, elipse, estrella, flor, hoja, _puntos_repartidos


def versos(r, c1, c2, fondo):
    """Estrofas como renglones de distinto largo, alineadas al centro, con una pluma que las escribe."""
    figs = []
    n = r.randint(3, 5)
    xs, paso = _puntos_repartidos(r, n, 70)
    for x in xs:
        renglones = r.choice([4, 5, 6])
        alto = 150 / (renglones + 1)
        for k in range(renglones):
            largo = paso * r.uniform(0.35, 0.8)
            y = 30 + k * alto
            figs.append(("line", [(x - largo / 2, y), (x + largo / 2, y)], c1 if k % 2 == 0 else c2, 4))
    xp = r.choice(xs) + paso * 0.35
    figs.append(hoja(xp, 180, 110, 26, -math.pi / 2 + 0.5, c2))
    figs.append(("line", [(xp, 180), (xp + 60, 82)], c1, 2))
    return figs


def pajaros_en_cable(r, c1, c2, fondo):
    """Pájaros posados en cables de luz, repartidos como notas en un pentagrama."""
    figs = []
    ys = [r.uniform(60, 80), r.uniform(110, 130)]
    for y in ys:
        figs.append(("line", [(t, y + 8 * math.sin(math.pi * t / W)) for t in range(0, W + 1, 70)], c2, 2))
    for y in ys:
        for _ in range(r.randint(5, 9)):
            x = r.uniform(30, W - 30)
            yy = y + 8 * math.sin(math.pi * x / W)
            s = r.uniform(9, 14)
            figs.append(elipse(x, yy - s * 0.9, s, s * 0.75, 0, c1, n=10))
            figs.append(("circle", x + s * 0.8 * r.choice([-1, 1]), yy - s * 1.6, s * 0.5, c1))
            figs.append(("line", [(x, yy - s * 0.2), (x, yy)], c1, 1.5))
    for _ in range(r.randint(2, 4)):
        x, y = r.uniform(30, W - 30), r.uniform(150, 185)
        figs.append(("line", [(x - 9, y - 4), (x, y), (x + 9, y - 4)], c1, 2))
    return figs


def petalos(r, c1, c2, fondo):
    """Pétalos sueltos que el viento lleva en diagonal, y una flor abierta de donde salen."""
    x0 = r.uniform(80, 240)
    pet, centro = flor(x0, r.uniform(80, 120), r.uniform(40, 56), r.choice([5, 6]), c1, c2, r.uniform(0, 1))
    figs = pet + [centro]
    for _ in range(r.randint(16, 26)):
        x = r.uniform(x0 + 60, W - 20)
        y = r.uniform(20, 180)
        figs.append(hoja(x, y, r.uniform(16, 28), r.uniform(8, 13), r.uniform(-0.6, 0.6), r.choice([c1, c2])))
    return figs


def lira(r, c1, c2, fondo):
    """Liras de brazos curvos y cuerdas tensas, el instrumento de la poesía antigua."""
    figs = []
    n = r.randint(3, 5)
    xs, paso = _puntos_repartidos(r, n, 90)
    for x in xs:
        s = r.uniform(60, 82)
        base = r.uniform(165, 180)
        figs.append(("line", [(x - s * 0.45, base - s * 1.7), (x - s * 0.6, base - s * 1.2), (x - s * 0.5, base - s * 0.55),
                              (x - s * 0.25, base)], c1, 5))
        figs.append(("line", [(x + s * 0.45, base - s * 1.7), (x + s * 0.6, base - s * 1.2), (x + s * 0.5, base - s * 0.55),
                              (x + s * 0.25, base)], c1, 5))
        figs.append(("line", [(x - s * 0.55, base - s * 1.5), (x + s * 0.55, base - s * 1.5)], c1, 4))
        figs.append(("line", [(x - s * 0.3, base), (x + s * 0.3, base)], c1, 5))
        for k in range(5):
            dx = -s * 0.24 + k * s * 0.12
            figs.append(("line", [(dx + x, base - s * 1.5), (dx + x, base)], c2, 1.5))
    for _ in range(r.randint(3, 6)):
        figs.append(estrella(r.uniform(20, W - 20), r.uniform(14, 40), r.uniform(4, 7), c2))
    return figs


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "versos": ("Versos", versos),
    "pajaros_en_cable": ("Pájaros en el cable", pajaros_en_cable),
    "petalos": ("Pétalos", petalos),
    "lira": ("Lira", lira),
}
