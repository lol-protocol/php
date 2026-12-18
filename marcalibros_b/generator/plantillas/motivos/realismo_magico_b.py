"""Motivos del Realismo mágico (2/2): maíz, pez dorado, gallo, lluvia, fantasma y alas."""

from nucleo.escena import ALTO, ANCHO, suave
from ..geometria import suelo_bajo
from .realismo_magico_a import color_oro


def _maiz(esc, rng, p, altura):
    """Cañas de maíz con mazorcas."""
    x0 = rng.uniform(0.25, 0.6) * ANCHO
    for k in range(rng.randint(3, 4)):
        x, h = x0 + k * rng.uniform(18, 26), rng.uniform(70, 104)
        y = suelo_bajo(altura, x)
        esc.poligono([(x - 1.5, y), (x - 1.5, y - h), (x + 1.5, y - h), (x + 1.5, y)], p["figura"])
        for sgn, dy in ((-1, 0.45), (1, 0.62), (-1, 0.78)):
            esc.poligono([(x, y - h * dy), (x + sgn * 22, y - h * dy - 14), (x + sgn * 24, y - h * dy - 10)], p["figura"])
        esc.poligono([(x + 1.5, y - h * 0.55), (x + 8, y - h * 0.62), (x + 5, y - h * 0.4)], color_oro(p))


def _pez_dorado(esc, rng, p, altura):
    """Tres pececillos de oro flotando en el aire."""
    oro = color_oro(p)
    x0, y0 = rng.uniform(0.3, 0.7) * ANCHO, rng.uniform(0.14, 0.24) * ALTO
    for dx, dy, s in ((0, 0, 11), (26, -22, 8), (-24, 20, 9)):
        x, y = x0 + dx, y0 + dy
        esc.poligono([(x - s, y), (x - s * 0.2, y - s * 0.5), (x + s * 0.8, y), (x - s * 0.2, y + s * 0.5)], oro)
        esc.poligono([(x + s * 0.7, y), (x + s * 1.4, y - s * 0.5), (x + s * 1.4, y + s * 0.5)], oro)


def _gallo(esc, rng, p, altura):
    """Gallo sobre un poste."""
    x = rng.uniform(0.3, 0.7) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 2, y), (x - 2, y - 24), (x + 2, y - 24), (x + 2, y)], p["figura"])
    esc.poligono([(x - 22, y - 30), (x - 30, y - 56), (x - 20, y - 48), (x - 20, y - 66), (x - 12, y - 50), (x - 8, y - 38),
                  (x - 2, y - 42), (x + 2, y - 58), (x + 6, y - 62), (x + 8, y - 70), (x + 12, y - 62), (x + 18, y - 60),
                  (x + 12, y - 54), (x + 10, y - 44), (x + 14, y - 34), (x + 8, y - 24), (x - 6, y - 24)], p["figura"])


def _lluvia(esc, rng, p, altura):
    """Lluvia oblicua (ambiente)."""
    for _ in range(rng.randint(26, 36)):
        x, y, l = rng.uniform(-10, ANCHO) , rng.uniform(0.04, 0.92) * ALTO, rng.uniform(14, 24)
        esc.poligono([(round(x, 1), round(y, 1)), (round(x + 1.6, 1), round(y, 1)), (round(x + 1.6 - l * 0.25, 1), round(y + l, 1)),
                      (round(x - l * 0.25, 1), round(y + l, 1))], p["sol"])


def _fantasma(esc, rng, p, altura):
    """Aparecido de sábana ondulante, con ojos."""
    x = rng.uniform(0.3, 0.7) * ANCHO
    y = suelo_bajo(altura, x)
    pts = [(x - 20, y), (x - 20, y - 40), (x - 14, y - 60), (x, y - 70), (x + 14, y - 60), (x + 20, y - 40), (x + 20, y)]
    pts += [(x + 20 - k * 8, y + (6 if k % 2 else -4)) for k in range(1, 5)]
    esc.poligono(pts, p["sol"])
    esc.circulo(x - 6, y - 50, 3.2, p["figura"])
    esc.circulo(x + 6, y - 50, 3.2, p["figura"])


def _alas(esc, rng, p, altura):
    """Par de alas enormes con siete plumas de punta redondeada, en el cielo."""
    x, y = rng.uniform(0.35, 0.65) * ANCHO, rng.uniform(0.12, 0.22) * ALTO
    borde = suave([(4, 10), (16, -8), (42, -20), (80, -10), (112, 16)], 4)
    for sgn in (-1, 1):
        pts = borde[:]
        for k in range(7):
            bx, by = 108 - 15 * k, 20 + 2.2 * k
            pts += [(bx, by), (bx + 2, by + 10 + k), (bx - 4, by + 21 + 2 * k), (bx - 9, by + 11 + k)]
        pts += [(6, 34)]
        esc.poligono([(round(x + sgn * a, 1), round(y + b, 1)) for a, b in pts], p["sol"])


MOTIVOS = {
    "maiz": _maiz, "pez_dorado": _pez_dorado, "gallo": _gallo, "lluvia": _lluvia, "fantasma": _fantasma,
    "alas": _alas,
}

ESCALAS = {
    "maiz": (1.3, "suelo"), "pez_dorado": (1.6, "centro"), "gallo": (1.7, "suelo"), "fantasma": (1.7, "suelo"),
    "alas": (1.5, "centro"),
}

FRENTE = {"lluvia"}

AMBIENTALES = {"lluvia"}
