"""Motivos del Renacimiento."""
import math

from nucleo.escena import ALTO
from ..geometria import arco_grueso, redondear_puntos, suelo_bajo, x_al_azar


def _cupula(esc, rng, p, altura):
    """Cúpula con linterna sobre tambor y base: el Duomo, en silueta."""
    x = x_al_azar(rng, 0.4, 0.6)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 34, y), (x - 34, y - 26), (x + 34, y - 26), (x + 34, y)], p["figura"])
    esc.poligono([(x - 26, y - 26), (x - 26, y - 44), (x + 26, y - 44), (x + 26, y - 26)], p["figura"])
    arco = [(x - 26 + 52 * k / 16, y - 44 - 34 * math.sin(math.pi * k / 16)) for k in range(17)]
    esc.poligono(redondear_puntos(arco), p["figura"])
    for k in (-14, 0, 14):
        esc.poligono([(x + k - 3, y - 30), (x + k - 3, y - 40), (x + k + 3, y - 40), (x + k + 3, y - 30)], p["sol"])
    esc.poligono([(x - 5, y - 78), (x - 5, y - 92), (x + 5, y - 92), (x + 5, y - 78)], p["figura"])
    esc.poligono([(x - 5, y - 92), (x, y - 104), (x + 5, y - 92)], p["figura"])
    esc.poligono([(x - 0.8, y - 104), (x - 0.8, y - 114), (x + 0.8, y - 114), (x + 0.8, y - 104)], p["figura"])


def _compas(esc, rng, p, altura):
    """Compás abierto sobre un círculo: la geometría del hombre de Vitruvio."""
    x, y = x_al_azar(rng, 0.4, 0.6), rng.uniform(0.16, 0.3) * ALTO
    esc.poligono([(x - 2, y - 40), (x - 24, y + 42), (x - 18, y + 44), (x + 2, y - 30)], p["figura"])
    esc.poligono([(x + 2, y - 40), (x + 24, y + 42), (x + 18, y + 44), (x - 2, y - 30)], p["figura"])
    esc.circulo(x, y - 40, 5, p["figura"])
    esc.circulo(x, y - 40, 2, p["sol"])
    arco_grueso(esc, x, y + 44, 26, 2.4, 190, 350, p["sol"])


def _hombre_vitruvio(esc, rng, p, altura):
    """Figura humana con brazos abiertos inscrita en un círculo."""
    x, y = x_al_azar(rng, 0.4, 0.6), rng.uniform(0.16, 0.3) * ALTO
    arco_grueso(esc, x, y, 44, 2.4, 0, 360, p["figura"], 28)
    esc.circulo(x, y - 24, 6, p["figura"])
    esc.poligono([(x - 5, y - 18), (x + 5, y - 18), (x + 7, y + 8), (x + 10, y + 36), (x + 3, y + 36), (x, y + 14),
                  (x - 3, y + 36), (x - 10, y + 36), (x - 7, y + 8)], p["figura"])
    esc.poligono([(x - 40, y - 8), (x - 5, y - 16), (x + 5, y - 16), (x + 40, y - 8), (x + 40, y - 4), (x + 5, y - 10),
                  (x - 5, y - 10), (x - 40, y - 4)], p["figura"])


MOTIVOS = {
    "cupula": _cupula, "compas": _compas, "hombre_vitruvio": _hombre_vitruvio,
}

ESCALAS = {
    "cupula": (1.5, "suelo"), "compas": (1.4, "centro"), "hombre_vitruvio": (1.4, "centro"),
}
