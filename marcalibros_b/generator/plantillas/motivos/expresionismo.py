"""Motivos del Expresionismo."""

from nucleo.escena import suave
from ..geometria import redondear_puntos, suelo_bajo, x_al_azar


def _grito(esc, rng, p, altura):
    """Figura ondulante con las manos en la cara y la boca abierta."""
    x = x_al_azar(rng, 0.4, 0.6)
    y = suelo_bajo(altura, x)
    cuerpo = suave([(x - 4, y), (x - 8, y - 30), (x - 2, y - 56), (x - 10, y - 74), (x - 4, y - 90)], 5)
    der = suave([(x + 6, y - 90), (x + 12, y - 74), (x + 4, y - 56), (x + 12, y - 30), (x + 8, y)], 5)
    esc.poligono(redondear_puntos(cuerpo + der), p["figura"])
    esc.circulo(x + 1, y - 104, 15, p["figura"])
    esc.poligono([(x - 6, y - 98), (x + 4, y - 98), (x + 4, y - 92), (x - 6, y - 92)], p["sol"])  # boca abierta
    esc.circulo(x - 5, y - 108, 2.6, p["sol"])
    esc.circulo(x + 6, y - 108, 2.6, p["sol"])
    esc.poligono([(x - 14, y - 94), (x - 22, y - 106), (x - 18, y - 110), (x - 8, y - 98)], p["figura"])
    esc.poligono([(x + 14, y - 94), (x + 22, y - 106), (x + 18, y - 110), (x + 8, y - 98)], p["figura"])


def _casas_torcidas(esc, rng, p, altura):
    """Casas inclinadas, de paredes y tejados que no cuadran (el Caligari)."""
    x = x_al_azar(rng, 0.4, 0.6)
    y = suelo_bajo(altura, x)
    for dx, h, inc in ((-42, 66, 9), (-8, 94, -7), (28, 74, 12)):
        b = x + dx
        esc.poligono(redondear_puntos([(b - 14, y), (b - 14 + inc, y - h), (b + 14 + inc, y - h), (b + 14, y)]), p["figura"])
        esc.poligono(redondear_puntos([(b - 18 + inc, y - h), (b + inc, y - h - 22), (b + 18 + inc, y - h)]), p["figura"])
        esc.poligono(redondear_puntos([(b - 4 + inc / 2, y - h * 0.45), (b - 4 + inc / 2, y - h * 0.3),
                         (b + 4 + inc / 2, y - h * 0.3), (b + 4 + inc / 2, y - h * 0.45)]), p["sol"])


MOTIVOS = {
    "grito": _grito, "casas_torcidas": _casas_torcidas,
}

ESCALAS = {
    "grito": (1.6, "suelo"), "casas_torcidas": (1.4, "suelo"),
}
