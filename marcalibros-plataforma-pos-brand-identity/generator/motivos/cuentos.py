"""Motivos de «Cuentos y leyendas» (tipo de texto)."""
import math

from .trazos import TAU, W, _arco, colinas, _colocar, estrella, _puntos_repartidos


def _torre(x, base, ancho, alto, c, fondo):
    figs = [("rect", x - ancho / 2, base - alto, ancho, alto, c),
            ("poly", [(x - ancho / 2 - 6, base - alto), (x + ancho / 2 + 6, base - alto), (x, base - alto - ancho * 1.1)], c),
            ("rect", x - 4, base - alto * 0.7, 8, 12, fondo)]
    return figs


def castillo(r, c1, c2, fondo):
    """Castillos de cuento en lo alto de una colina, con torres puntiagudas y estandartes."""
    figs = [colinas(r, 170, 10, c2)]
    for _ in range(r.randint(1, 2)):
        x = r.uniform(200, W - 200)
        base = 166
        muro = r.uniform(120, 200)
        figs.append(("rect", x - muro / 2, base - 50, muro, 50, c1))
        for k in range(int(muro // 16)):
            figs.append(("rect", x - muro / 2 + k * 16, base - 58, 9, 8, c1))
        figs.append(("poly", [(x - 14, base), (x + 14, base), (x + 14, base - 22), (x, base - 32), (x - 14, base - 22)], fondo))
        for dx in (-muro / 2, muro / 2):
            figs += _torre(x + dx, base, 30, r.uniform(80, 100), c1, fondo)
        alto = r.uniform(105, 120)
        figs += _torre(x, base - 50, 34, alto - 50, c1, fondo)
        tope = base - alto - 34 * 1.1
        figs.append(("line", [(x, tope), (x, tope - 18)], c1, 2))
        figs.append(("poly", [(x, tope - 18), (x + 18, tope - 13), (x, tope - 8)], c2))
    for _ in range(r.randint(3, 6)):
        figs.append(estrella(r.uniform(20, W - 20), r.uniform(14, 50), r.uniform(5, 9), c2))
    return figs


def hongos(r, c1, c2, fondo):
    """Hongos de sombrero redondo y con lunares, entre la hierba de un bosque encantado."""
    figs = []
    n = r.randint(6, 9)
    xs, paso = _puntos_repartidos(r, n, 50)
    for x in xs:
        base = r.uniform(178, 190)
        alto = r.uniform(40, 110)
        rad = r.uniform(26, min(58, paso * 0.48))
        figs.append(("rect", x - rad * 0.22, base - alto, rad * 0.44, alto, c2))
        figs.append(("poly", _arco(x, base - alto + 4, rad, math.pi, TAU, n=10), c1))
        for _ in range(r.randint(2, 4)):
            a = r.uniform(math.pi * 1.15, math.pi * 1.85)
            d = rad * r.uniform(0.35, 0.7)
            figs.append(("circle", x + d * math.cos(a), base - alto + 4 + d * math.sin(a), rad * 0.12, fondo))
    for _ in range(r.randint(10, 16)):
        x = r.uniform(10, W - 10)
        figs.append(("line", [(x, 194), (x + r.uniform(-6, 6), 194 - r.uniform(10, 22))], c2, 2))
    return figs


def _llave(x, y, largo, ang, c, fondo):
    cuerpo = [("ring", x, y, largo * 0.16, c, 4)]
    cuerpo.append(("line", _colocar([(largo * 0.16, 0), (largo, 0)], x, y, ang), c, 4))
    for d in (0.78, 0.92):
        cuerpo.append(("line", _colocar([(largo * d, 0), (largo * d, largo * 0.14)], x, y, ang), c, 4))
    return cuerpo


def llaves(r, c1, c2, fondo):
    """Llaves antiguas de distintos tamaños colgadas de un hilo, como las de una puerta que esconde un secreto."""
    figs = [("line", [(0, 22), (W, 22)], c2, 2)]
    n = r.randint(6, 9)
    xs, paso = _puntos_repartidos(r, n, 60)
    for x in xs:
        largo = r.uniform(80, 140)
        ang = math.pi / 2 + r.uniform(-0.25, 0.25)
        figs.append(("line", [(x, 22), (x, 40)], c2, 1.5))
        figs += _llave(x, 40 + largo * 0.16, largo, ang, r.choice([c1, c1, c2]), fondo)
    return figs


def coronas(r, c1, c2, fondo):
    """Coronas de reyes de cuento, con picos, gemas redondas y una banda decorada."""
    figs = []
    n = r.randint(4, 6)
    xs, paso = _puntos_repartidos(r, n, 80)
    for x in xs:
        ancho = r.uniform(70, min(130, paso * 0.8))
        base = r.uniform(140, 165)
        alto = ancho * r.uniform(0.55, 0.75)
        picos = r.choice([3, 5])
        pts = [(x - ancho / 2, base)]
        for k in range(picos * 2 + 1):
            px = x - ancho / 2 + ancho * k / (picos * 2)
            py = base - alto if k % 2 == 0 else base - alto * 0.55
            pts.append((px, py))
        pts.append((x + ancho / 2, base))
        figs.append(("poly", pts, c1))
        figs.append(("rect", x - ancho / 2, base - alto * 0.3, ancho, alto * 0.14, c2))
        for k in range(0, picos * 2 + 1, 2):
            figs.append(("circle", x - ancho / 2 + ancho * k / (picos * 2), base - alto - 5, 5, c2))
    for _ in range(r.randint(4, 8)):
        figs.append(estrella(r.uniform(20, W - 20), r.uniform(14, 60), r.uniform(4, 8), c2))
    return figs


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "castillo": ("Castillo", castillo),
    "hongos": ("Hongos", hongos),
    "llaves": ("Llaves", llaves),
    "coronas": ("Coronas", coronas),
}
