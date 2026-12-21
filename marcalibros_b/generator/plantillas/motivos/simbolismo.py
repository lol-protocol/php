"""Motivos del Simbolismo."""
import math

from nucleo.escena import ALTO, mover, suave
from ..geometria import suelo_bajo, x_al_azar


def _esfinge(esc, rng, p, altura):
    """Esfinge tendida, de perfil: tocado de nemes, zarpas adelantadas y grupa."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    espalda = suave([(-82, -2), (-80, -14), (-62, -21), (-36, -22), (-12, -24), (-2, -28)], 3)
    cabeza = [(-6, -40), (-14, -50), (-10, -60), (-4, -68), (-2, -76), (6, -78), (14, -74), (16, -66), (18, -61), (19, -56), (16, -52),
              (17, -46), (13, -42)]
    pecho = suave([(13, -42), (14, -32), (22, -23), (38, -19)], 3)
    zarpas = [(66, -13), (70, -8), (70, 0), (-76, 0), (-90, 0), (-92, -6), (-86, -8)]
    esc.poligono(mover(espalda + cabeza + pecho + zarpas, x, y), p["figura"])


def _espejo(esc, rng, p, altura):
    """Espejo ovalado sobre pie: el marco oscuro y el reflejo claro."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    contorno = lambda rx, ry, cy: [(round(x + rx * math.cos(a), 1), round(cy + ry * math.sin(a), 1)) for a in [i * math.pi / 10 for i in range(20)]]
    esc.poligono([(x - 2, y), (x - 2, y - 30), (x + 2, y - 30), (x + 2, y)], p["figura"])
    esc.poligono(contorno(24, 40, y - 68), p["figura"])
    esc.poligono(contorno(19, 35, y - 68), p["sol"])
    esc.poligono([(x - 8, y - 84), (x - 3, y - 90), (x + 6, y - 66), (x + 1, y - 60)], p["figura"])


def _mano(esc, rng, p, altura):
    """Mano abierta que emerge del suelo: cuatro dedos de punta redonda y el pulgar."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    pts = [(-9, 0), (-10, -30), (-11, -36)]
    for i, alto in enumerate((60, 74, 78, 68)):
        xl = -10 + 6.8 * i
        pts += [(xl, -38 - 0), (xl, -alto + 2.8)] + [(round(xl + 2.8 - 2.8 * math.cos(a), 1), round(-alto + 2.8 - 2.8 * math.sin(a), 1))
                                                   for a in (math.pi / 6 * k for k in range(1, 6))] + [(xl + 5.6, -38)]
    pts += [(17, -36), (24, -50), (27, -57), (31, -53), (28, -46), (22, -32), (14, -22), (10, 0)]
    esc.poligono(mover(pts, x, y), p["figura"])


def _creciente(esc, rng, p, altura):
    """Luna creciente grande, como una hoz en el cielo."""
    x, y = x_al_azar(rng, 0.4, 0.6), rng.uniform(0.1, 0.22) * ALTO
    r = 40
    ext = [(round(x - r * math.cos(a), 1), round(y + r * math.sin(a), 1)) for a in [math.radians(-70 + k * 140 / 12) for k in range(13)]]
    inte = [(round(x - 14 - (r - 4) * math.cos(a), 1), round(y + (r - 4) * math.sin(a), 1)) for a in [math.radians(70 - k * 140 / 12) for k in range(13)]]
    esc.poligono(ext + inte, p["sol"])


def _escalera(esc, rng, p, altura):
    """Escalera que sube hacia ninguna parte."""
    x = x_al_azar(rng, 0.25, 0.55)
    y = suelo_bajo(altura, x)
    pts = [(x, y)]
    for k in range(8):
        pts += [(x + k * 10, y - k * 11 - 11), (x + k * 10 + 10, y - k * 11 - 11)]
    pts += [(x + 80, y)]
    esc.poligono(pts, p["figura"])


MOTIVOS = {
    "esfinge": _esfinge, "espejo": _espejo, "mano": _mano, "creciente": _creciente, "escalera": _escalera,
}

ESCALAS = {
    "esfinge": (1.6, "suelo"), "espejo": (1.3, "suelo"), "mano": (1.7, "suelo"), "creciente": (1.5, "centro"),
    "escalera": (1.5, "suelo"),
}
