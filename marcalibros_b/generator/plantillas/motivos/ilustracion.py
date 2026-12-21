"""Motivos de la Ilustración."""
import math

from nucleo.escena import ALTO
from ..geometria import redondear_puntos, suelo_bajo, x_al_azar


def _globo(esc, rng, p, altura):
    """Globo aerostático (los Montgolfier, 1783) con su cesta."""
    x, y = x_al_azar(rng, 0.35, 0.65), rng.uniform(0.14, 0.3) * ALTO
    r = 26
    esc.circulo(x, y, r, p["figura"])
    esc.poligono([(x - r + 4, y + 12), (x - 7, y + 40), (x + 7, y + 40), (x + r - 4, y + 12)], p["figura"])
    esc.poligono([(x - 5, y - r), (x - 12, y - 2), (x - 5, y + 20), (x + 5, y + 20), (x + 12, y - 2), (x + 5, y - r)], p["sol"])
    esc.poligono([(x - 7, y + 40), (x - 5, y + 52), (x + 5, y + 52), (x + 7, y + 40)], p["figura"])
    esc.poligono([(x - 7, y + 52), (x - 7, y + 62), (x + 7, y + 62), (x + 7, y + 52)], p["figura"])


def _balanza(esc, rng, p, altura):
    """Balanza de platillos: la justicia y la razón."""
    x = x_al_azar(rng, 0.4, 0.6)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 14, y), (x - 10, y - 6), (x + 10, y - 6), (x + 14, y)], p["figura"])
    esc.poligono([(x - 2, y - 6), (x - 2, y - 70), (x + 2, y - 70), (x + 2, y - 6)], p["figura"])
    esc.poligono([(x - 36, y - 74), (x + 36, y - 74), (x + 36, y - 70), (x - 36, y - 70)], p["figura"])
    esc.circulo(x, y - 72, 4, p["figura"])
    for sx in (-36, 36):
        esc.poligono([(x + sx - 0.8, y - 72), (x + sx - 14, y - 40), (x + sx - 12, y - 40), (x + sx, y - 72)], p["figura"])
        esc.poligono([(x + sx + 0.8, y - 72), (x + sx + 14, y - 40), (x + sx + 12, y - 40), (x + sx, y - 72)], p["figura"])
        pl = [(x + sx - 15 + 30 * k / 10, y - 40 + 8 * math.sin(math.pi * k / 10)) for k in range(11)]
        esc.poligono(redondear_puntos(pl), p["figura"])


def _telescopio(esc, rng, p, altura):
    """Telescopio sobre trípode, apuntado al cielo."""
    x = x_al_azar(rng, 0.35, 0.65)
    y = suelo_bajo(altura, x)
    for dx in (-20, 0, 20):
        esc.poligono([(x - 1.5, y - 40), (x + 1.5, y - 40), (x + dx + 1.5, y), (x + dx - 1.5, y)], p["figura"])
    esc.poligono([(x - 18, y - 36), (x - 14, y - 44), (x + 40, y - 84), (x + 46, y - 74)], p["figura"])
    esc.poligono([(x + 34, y - 88), (x + 50, y - 78), (x + 46, y - 70), (x + 30, y - 80)], p["figura"])


MOTIVOS = {
    "globo": _globo, "balanza": _balanza, "telescopio": _telescopio,
}

ESCALAS = {
    "globo": (1.4, "centro"), "balanza": (1.6, "suelo"), "telescopio": (1.4, "suelo"),
}
