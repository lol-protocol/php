"""Motivos del Naturalismo."""

from nucleo.escena import ALTO, ANCHO
from ..geometria import suelo_bajo, x_al_azar


def _mina(esc, rng, p, altura):
    """Castillete de mina: torre en A con polea, y la casa de máquinas."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 20, y), (x - 3, y - 80), (x + 3, y - 80), (x + 20, y), (x + 14, y), (x, y - 62), (x - 14, y)], p["figura"])
    esc.poligono([(x - 14, y - 36), (x + 14, y - 36), (x + 14, y - 32), (x - 14, y - 32)], p["figura"])
    esc.circulo(x, y - 86, 11, p["figura"])
    esc.circulo(x, y - 86, 4, p["sol"])
    esc.poligono([(x + 24, y), (x + 24, y - 26), (x + 40, y - 34), (x + 58, y - 26), (x + 58, y)], p["figura"])


def _surcos(esc, rng, p, altura):
    """Surcos de un campo arado que convergen hacia el horizonte (ambiente)."""
    base = rng.uniform(0.88, 0.9) * ALTO
    fin = ALTO - 100  # los estratos de tierra ocupan los últimos 96 px
    for k in range(7):
        x = -30 + k * 40
        esc.poligono([(x, fin), (x + 4, fin), (ANCHO / 2 + (x - ANCHO / 2) * 0.12 + 1, base),
                      (ANCHO / 2 + (x - ANCHO / 2) * 0.12 - 1, base)], p["figura"])


def _trigal(esc, rng, p, altura):
    """Espigas de trigo al pie del paisaje (ambiente). Cada espiga es un solo polígono en
    zigzag, para que la pieza no pese de más."""
    for _ in range(rng.randint(8, 11)):
        x = rng.uniform(8, ANCHO - 8)
        h = rng.uniform(46, 78)
        y = ALTO - 94
        esc.poligono([(x - 1, y), (x - 1, y - h), (x + 1, y - h), (x + 1, y)], p["figura"])
        izq = [(round(x - 5.5, 1), round(y - h + k * 5.5 + 1, 1)) for k in range(5)]
        der = [(round(x + 5.5, 1), round(y - h + k * 5.5 + 1, 1)) for k in range(5)]
        zig = []
        for k in range(5):
            zig += [(izq[k][0], izq[k][1]), (round(x - 1.5, 1), round(izq[k][1] + 2.5, 1))]
        zag = []
        for k in range(5):
            zag += [(der[k][0], der[k][1]), (round(x + 1.5, 1), round(der[k][1] + 2.5, 1))]
        esc.poligono([(x, round(y - h - 6, 1))] + zig + [(round(x, 1), round(y - h + 28, 1))] + zag[::-1], p["sol"])


def _pozo(esc, rng, p, altura):
    """Pozo de piedra con tejadillo y cubo."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 16, y), (x - 16, y - 20), (x + 16, y - 20), (x + 16, y)], p["figura"])
    esc.poligono([(x - 18, y - 56), (x, y - 70), (x + 18, y - 56)], p["figura"])
    for sgn in (-1, 1):
        esc.poligono([(x + sgn * 14 - 1.5, y - 20), (x + sgn * 14 - 1.5, y - 56), (x + sgn * 14 + 1.5, y - 56),
                      (x + sgn * 14 + 1.5, y - 20)], p["figura"])
    esc.poligono([(x - 5, y - 40), (x + 5, y - 40), (x + 4, y - 30), (x - 4, y - 30)], p["sol"])


MOTIVOS = {
    "mina": _mina, "surcos": _surcos, "trigal": _trigal, "pozo": _pozo,
}

ESCALAS = {
    "mina": (1.5, "suelo"), "pozo": (1.7, "suelo"),
}

FRENTE = {"surcos", "trigal"}

AMBIENTALES = {"surcos", "trigal"}
