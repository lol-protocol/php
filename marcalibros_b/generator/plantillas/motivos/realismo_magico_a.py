"""Motivos del Realismo mágico (1/2): mariposas amarillas, pétalos, ceiba, casa colonial y volcán."""
import math

from nucleo.color import contraste
from nucleo.escena import ALTO, ANCHO
from ..geometria import suelo_bajo


def mariposa(esc, x, y, s, color):
    esc.poligono([(x, y), (x - s, y - s * 0.9), (x - s * 0.9, y + s * 0.1)], color)
    esc.poligono([(x, y), (x - s * 0.7, y + s * 0.2), (x - s * 0.5, y + s * 0.9)], color)
    esc.poligono([(x, y), (x + s, y - s * 0.9), (x + s * 0.9, y + s * 0.1)], color)
    esc.poligono([(x, y), (x + s * 0.7, y + s * 0.2), (x + s * 0.5, y + s * 0.9)], color)


ORO = "#F2C94C"  # el amarillo de las mariposas de Macondo


def color_oro(p):
    """Oro de las mariposas y los pétalos si se distingue del cielo; si no, la silueta."""
    return ORO if contraste(ORO, p["cielo_bajo"]) >= 1.8 and contraste(ORO, p["cielo_alto"]) >= 1.8 else p["figura"]


def _mariposas(esc, rng, p, altura):
    """Mariposas amarillas a la deriva (ambiente)."""
    oro = color_oro(p)
    for _ in range(rng.randint(6, 9)):
        y = rng.uniform(0.06, 0.28) * ALTO if rng.random() < 0.6 else rng.uniform(0.62, 0.8) * ALTO
        mariposa(esc, rng.uniform(0.12, 0.88) * ANCHO, y, rng.uniform(8, 14), oro)


def _petalos(esc, rng, p, altura):
    """Lluvia de flores amarillas (ambiente)."""
    oro = color_oro(p)
    for _ in range(rng.randint(34, 48)):
        x, y, s = rng.uniform(0.04, 0.96) * ANCHO, rng.uniform(0.04, 0.9) * ALTO, rng.uniform(4, 8)
        a = rng.uniform(0, math.pi)
        c, sn = math.cos(a), math.sin(a)
        esc.poligono([(round(x + c * s * 1.5, 1), round(y + sn * s * 1.5, 1)), (round(x - sn * s * 0.8, 1), round(y + c * s * 0.8, 1)),
                      (round(x - c * s * 1.5, 1), round(y - sn * s * 1.5, 1)), (round(x + sn * s * 0.8, 1), round(y - c * s * 0.8, 1))], oro)


def _ceiba(esc, rng, p, altura):
    """Ceiba: tronco con raíces tabulares y copa ancha y plana."""
    x = rng.uniform(0.3, 0.7) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 30, y), (x - 14, y - 22), (x - 8, y - 60), (x - 7, y - 80), (x + 7, y - 80), (x + 8, y - 60),
                  (x + 14, y - 22), (x + 30, y)], p["figura"])
    for dx, dy, r in ((-36, 0, 22), (-14, -10, 26), (12, -8, 26), (34, 2, 22), (0, 8, 24)):
        esc.circulo(round(x + dx, 1), round(y - 100 + dy, 1), r, p["figura"])


def _casa_colonial(esc, rng, p, altura):
    """Casa colonial baja con tejado, espadaña y portal encendido."""
    x = rng.uniform(0.3, 0.7) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 46, y), (x - 46, y - 34), (x + 46, y - 34), (x + 46, y)], p["figura"])
    esc.poligono([(x - 54, y - 34), (x - 38, y - 50), (x + 38, y - 50), (x + 54, y - 34)], p["figura"])
    esc.poligono([(x - 6, y - 50), (x - 6, y - 66), (x - 2, y - 72), (x + 2, y - 72), (x + 6, y - 66), (x + 6, y - 50)], p["figura"])
    esc.poligono([(x - 8, y), (x - 8, y - 20), (x - 4, y - 25), (x + 4, y - 25), (x + 8, y - 20), (x + 8, y)], p["sol"])
    for dx in (-30, 24):
        esc.poligono([(x + dx, y - 14), (x + dx, y - 26), (x + dx + 8, y - 26), (x + dx + 8, y - 14)], p["sol"])


def _volcan(esc, rng, p, altura):
    """Volcán de cono perfecto con un penacho de humo."""
    x = rng.uniform(0.3, 0.7) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 84, y), (x - 14, y - 92), (x - 6, y - 98), (x + 6, y - 98), (x + 14, y - 92), (x + 84, y)], p["figura"])
    for dx, dy, r in ((4, -112, 8), (-4, -126, 11), (8, -142, 13)):
        esc.circulo(round(x + dx, 1), round(y + dy, 1), r, p["sol"])


MOTIVOS = {
    "mariposas": _mariposas, "petalos": _petalos, "ceiba": _ceiba, "casa_colonial": _casa_colonial,
    "volcan": _volcan,
}

ESCALAS = {
    "ceiba": (1.2, "suelo"), "casa_colonial": (1.5, "suelo"), "volcan": (1.2, "suelo"),
}

FRENTE = {"petalos"}

AMBIENTALES = {"mariposas", "petalos"}
