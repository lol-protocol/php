"""Motivos de «Historia» (tipo de texto)."""
from .trazos import W, colinas, elipse, estrella, _puntos_repartidos


def linea_de_tiempo(r, c1, c2, fondo):
    """Una línea de tiempo con hitos: círculos, banderas y tramos que marcan épocas."""
    y = r.uniform(95, 110)
    figs = [("line", [(20, y), (W - 20, y)], c1, 4)]
    x = 50.0
    arriba = r.random() < 0.5
    while x < W - 60:
        tramo = r.uniform(70, 160)
        if r.random() < 0.35:
            figs.append(("rect", x, y - 8 if arriba else y + 2, tramo, 6, c2))
        figs.append(("circle", x, y, r.uniform(7, 11), c1))
        largo = r.uniform(30, 60)
        y2 = y - largo if arriba else y + largo
        figs.append(("line", [(x, y), (x, y2)], c1, 2))
        if r.random() < 0.5:
            figs.append(("poly", [(x, y2), (x + 24, y2 + (6 if arriba else -6)), (x, y2 + (12 if arriba else -12))], c2))
        else:
            figs.append(("rect", x - 16, y2 - (12 if arriba else -2), 32, 10, c2))
        arriba = not arriba
        x += tramo
    figs.append(("poly", [(W - 20, y - 10), (W, y), (W - 20, y + 10)], c1))
    return figs


def piramides(r, c1, c2, fondo):
    """Pirámides de escalones y de caras lisas en el desierto, con el sol bajo."""
    figs = [("circle", r.uniform(200, W - 200), r.uniform(50, 80), r.uniform(20, 32), c2)]
    figs.append(colinas(r, 172, 4, c2, paso=60))
    n = r.randint(2, 4)
    xs, paso = _puntos_repartidos(r, n, 160)
    for x in xs:
        base = 176
        ancho = r.uniform(140, min(260, paso * 0.9))
        alto = ancho * r.uniform(0.45, 0.6)
        if r.random() < 0.5:
            figs.append(("poly", [(x - ancho / 2, base), (x + ancho / 2, base), (x, base - alto)], c1))
            figs.append(("poly", [(x, base - alto), (x + ancho / 2, base), (x + ancho * 0.12, base)], c2))
        else:
            escalones = r.randint(4, 6)
            for k in range(escalones):
                w = ancho * (1 - k / escalones)
                h = alto / escalones
                figs.append(("rect", x - w / 2, base - (k + 1) * h, w, h - 2, c1))
    return figs


def monedas(r, c1, c2, fondo):
    """Monedas antiguas apiladas y sueltas, con el canto estriado y un perfil geométrico."""
    figs = []
    n = r.randint(5, 8)
    xs, paso = _puntos_repartidos(r, n, 60)
    for x in xs:
        rad = r.uniform(24, min(42, paso * 0.4))
        if r.random() < 0.45:
            base = 180
            for k in range(r.randint(3, 7)):
                figs.append(elipse(x, base - k * 9, rad, rad * 0.32, 0, c1 if k % 2 == 0 else c2, n=14))
        else:
            cy = r.uniform(70, 140)
            figs.append(("circle", x, cy, rad, c1))
            figs.append(("ring", x, cy, rad * 0.8, fondo, 2))
            figs.append(estrella(x, cy, rad * 0.45, c2, puntas=r.choice([5, 6, 8]), k=0.45))
    return figs


def reloj_de_arena(r, c1, c2, fondo):
    """Relojes de arena con marco de madera: la arena que cae arriba y se amontona abajo."""
    figs = []
    n = r.randint(4, 6)
    xs, paso = _puntos_repartidos(r, n, 80)
    for x in xs:
        s = r.uniform(34, min(52, paso * 0.4))
        top, bot = r.uniform(20, 34), r.uniform(166, 182)
        mid = (top + bot) / 2
        figs.append(("rect", x - s - 6, top - 8, 2 * s + 12, 8, c1))
        figs.append(("rect", x - s - 6, bot, 2 * s + 12, 8, c1))
        figs.append(("line", [(x - s - 2, top), (x - s - 2, bot)], c1, 3))
        figs.append(("line", [(x + s + 2, top), (x + s + 2, bot)], c1, 3))
        figs.append(("line", [(x - s * 0.85, top), (x - 4, mid), (x - s * 0.85, bot)], c1, 2))
        figs.append(("line", [(x + s * 0.85, top), (x + 4, mid), (x + s * 0.85, bot)], c1, 2))
        lleno = r.uniform(0.2, 0.8)
        h = (mid - top) * (1 - lleno)          # alto de la arena que queda arriba
        w = s * 0.8 * h / (mid - top)           # el vidrio se angosta en línea recta hacia el centro
        figs.append(("poly", [(x - w, mid - h), (x + w, mid - h), (x, mid)], c2))
        figs.append(("poly", [(x - s * 0.8, bot - 1), (x + s * 0.8, bot - 1), (x, bot - (bot - mid) * lleno)], c2))
        figs.append(("line", [(x, mid), (x, bot - (bot - mid) * lleno)], c2, 1.5))
    return figs


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "linea_de_tiempo": ("Línea de tiempo", linea_de_tiempo),
    "piramides": ("Pirámides", piramides),
    "monedas": ("Monedas", monedas),
    "reloj_de_arena": ("Reloj de arena", reloj_de_arena),
}
