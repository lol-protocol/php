"""Motivos de las Literaturas de Oriente."""
import math

from nucleo.escena import ALTO
from ..geometria import redondear_puntos, suelo_bajo, x_al_azar


def _pagoda(esc, rng, p, altura):
    """Pagoda de cinco pisos con aleros curvos."""
    x = x_al_azar(rng, 0.4, 0.6)
    y = suelo_bajo(altura, x)
    base = y
    for k in range(5):
        w = 30 - k * 4
        h = 16
        top = base - h
        esc.poligono([(x - w + 6, base), (x - w + 6, top), (x + w - 6, top), (x + w - 6, base)], p["figura"])
        alero = [(x - w - 6, top + 2), (x - w + 4, top - 2), (x, top - 8), (x + w - 4, top - 2), (x + w + 6, top + 2),
                 (x + w - 4, top + 5), (x - w + 4, top + 5)]
        esc.poligono(redondear_puntos(alero), p["figura"])
        esc.poligono([(x - 3, base - 2), (x - 3, top + 3), (x + 3, top + 3), (x + 3, base - 2)], p["sol"])
        base = top - 6
    esc.poligono([(x - 1, base), (x - 1, base - 18), (x + 1, base - 18), (x + 1, base)], p["figura"])


def _grulla(esc, rng, p, altura):
    """Grulla en vuelo, de alas desplegadas y cuello largo."""
    x, y = x_al_azar(rng, 0.35, 0.65), rng.uniform(0.14, 0.3) * ALTO
    esc.poligono(redondear_puntos([(x - 10, y + 2), (x + 8, y - 2), (x + 30, y - 10), (x + 44, y - 4), (x + 28, y + 4), (x + 8, y + 8)]), p["figura"])
    esc.poligono(redondear_puntos([(x - 4, y), (x - 20, y - 30), (x - 44, y - 40), (x - 22, y - 22), (x + 4, y - 4)]), p["figura"])
    esc.poligono(redondear_puntos([(x - 4, y + 2), (x - 20, y + 30), (x - 40, y + 36), (x - 18, y + 20), (x + 4, y + 6)]), p["figura"])
    esc.poligono(redondear_puntos([(x + 30, y - 10), (x + 56, y - 20), (x + 70, y - 18), (x + 56, y - 14), (x + 38, y - 6)]), p["figura"])
    esc.poligono(redondear_puntos([(x + 70, y - 18), (x + 82, y - 16), (x + 70, y - 15)]), p["figura"])
    esc.poligono(redondear_puntos([(x - 10, y + 2), (x - 30, y + 6), (x - 42, y + 12), (x - 30, y + 8), (x - 8, y + 6)]), p["figura"])


def _farolillo(esc, rng, p, altura):
    """Farolillo de papel colgado de un cordel, con aros y borla."""
    x, y = x_al_azar(rng, 0.35, 0.65), rng.uniform(0.12, 0.3) * ALTO
    esc.poligono([(x - 0.8, y - 40), (x - 0.8, y), (x + 0.8, y), (x + 0.8, y - 40)], p["figura"])
    esc.poligono([(x - 10, y), (x + 10, y), (x + 10, y + 4), (x - 10, y + 4)], p["figura"])
    esc.poligono(redondear_puntos([(x - 10, y + 4), (x + 10, y + 4), (x + 18, y + 14), (x + 20, y + 32), (x + 18, y + 50), (x + 10, y + 60),
                     (x - 10, y + 60), (x - 18, y + 50), (x - 20, y + 32), (x - 18, y + 14)]), p["figura"])
    for dy in (14, 24, 34, 44):
        esc.poligono([(x - 19, y + dy), (x + 19, y + dy), (x + 19, y + dy + 1.4), (x - 19, y + dy + 1.4)], p["sol"])
    esc.poligono([(x - 10, y + 60), (x + 10, y + 60), (x + 10, y + 64), (x - 10, y + 64)], p["figura"])
    esc.poligono([(x - 1, y + 64), (x - 3, y + 84), (x + 3, y + 84), (x + 1, y + 64)], p["figura"])


def _bambu(esc, rng, p, altura):
    """Tres cañas de bambú con nudos y hojas lanceoladas."""
    x = x_al_azar(rng, 0.4, 0.6)
    y = suelo_bajo(altura, x)
    for dx, h in ((-14, 120), (0, 150), (14, 108)):
        esc.poligono([(x + dx - 3, y), (x + dx - 3, y - h), (x + dx + 3, y - h), (x + dx + 3, y)], p["figura"])
        for k in range(1, int(h // 24) + 1):
            esc.poligono([(x + dx - 4.5, y - k * 24), (x + dx - 4.5, y - k * 24 - 2.6), (x + dx + 4.5, y - k * 24 - 2.6), (x + dx + 4.5, y - k * 24)], p["sol"])
        for k, lado in ((2, 1), (3, -1), (4, 1)):
            yy = y - k * 24
            if yy > y - h + 10:
                esc.poligono(redondear_puntos([(x + dx, yy), (x + dx + lado * 26, yy - 12), (x + dx + lado * 8, yy + 2)]), p["figura"])


def _minarete(esc, rng, p, altura):
    """Minarete esbelto con balcón y cúpula, junto a una cúpula pequeña."""
    x = x_al_azar(rng, 0.4, 0.6)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 7, y), (x - 5, y - 104), (x + 5, y - 104), (x + 7, y)], p["figura"])
    esc.poligono([(x - 11, y - 104), (x - 11, y - 110), (x + 11, y - 110), (x + 11, y - 104)], p["figura"])
    esc.poligono([(x - 6, y - 110), (x - 6, y - 128), (x + 6, y - 128), (x + 6, y - 110)], p["figura"])
    arco = [(x - 6 + 12 * k / 10, y - 128 - 14 * math.sin(math.pi * k / 10)) for k in range(11)]
    esc.poligono(redondear_puntos(arco), p["figura"])
    esc.poligono([(x - 0.8, y - 142), (x - 0.8, y - 152), (x + 0.8, y - 152), (x + 0.8, y - 142)], p["figura"])
    esc.poligono(redondear_puntos([(x + 12, y), (x + 12, y - 22), (x + 40, y - 22), (x + 40, y)]), p["figura"])
    cup = [(x + 12 + 28 * k / 14, y - 22 - 22 * math.sin(math.pi * k / 14)) for k in range(15)]
    esc.poligono(redondear_puntos(cup), p["figura"])
    esc.poligono([(x + 24, y), (x + 24, y - 12), (x + 28, y - 12), (x + 28, y)], p["sol"])


def _torii(esc, rng, p, altura):
    """Torii: dos postes y dos travesaños de remate curvo."""
    x = x_al_azar(rng, 0.4, 0.6)
    y = suelo_bajo(altura, x)
    for dx in (-24, 24):
        esc.poligono([(x + dx - 4, y), (x + dx - 3, y - 84), (x + dx + 3, y - 84), (x + dx + 4, y)], p["figura"])
    esc.poligono(redondear_puntos([(x - 40, y - 88), (x - 30, y - 94), (x + 30, y - 94), (x + 40, y - 88), (x + 40, y - 84), (x - 40, y - 84)]), p["figura"])
    esc.poligono([(x - 30, y - 74), (x + 30, y - 74), (x + 30, y - 68), (x - 30, y - 68)], p["figura"])
    esc.poligono([(x - 3, y - 84), (x + 3, y - 84), (x + 3, y - 74), (x - 3, y - 74)], p["figura"])


MOTIVOS = {
    "pagoda": _pagoda, "grulla": _grulla, "farolillo": _farolillo, "bambu": _bambu, "minarete": _minarete,
    "torii": _torii,
}

ESCALAS = {
    "pagoda": (1.5, "suelo"), "grulla": (1.3, "centro"), "farolillo": (1.6, "centro"), "bambu": (1.5, "suelo"),
    "minarete": (1.3, "suelo"), "torii": (1.6, "suelo"),
}
