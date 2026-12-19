"""Biblioteca de motivos: objetos y figuras."""
import math

from nucleo.escena import ALTO, ANCHO
from ..geometria import suelo_bajo


def _rosa(esc, rng, p, altura):
    """Rosa de cinco pétalos sobre un tallo."""
    x = rng.uniform(0.15, 0.85) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 1.2, y), (x - 1.2, y - 40), (x + 1.2, y - 40), (x + 1.2, y)], p["figura"])
    esc.poligono([(x, y - 18), (x + 14, y - 28), (x + 4, y - 14)], p["figura"])
    for k in range(5):
        a = 2 * math.pi * k / 5
        esc.circulo(round(x + 7 * math.cos(a), 1), round(y - 48 + 7 * math.sin(a), 1), 6, p["sol"])
    esc.circulo(x, y - 48, 4, p["figura"])


def _lira(esc, rng, p, altura):
    """Lira: dos brazos curvos, travesaño y base."""
    x = rng.uniform(0.2, 0.8) * ANCHO
    y = suelo_bajo(altura, x)
    brazo = [(x - 5 - 13 * math.sin(t / 8 * math.pi), y - 8 - t * 6) for t in range(0, 9)]
    esc.poligono([(x - 11, y), (x - 11, y - 8), (x + 11, y - 8), (x + 11, y)], p["figura"])
    for sgn in (-1, 1):
        ext = [(round(a if sgn < 0 else 2 * x - a, 1), round(b, 1)) for a, b in brazo]
        inte = [(round(a - sgn * 2.6, 1), b) for a, b in ext]
        esc.poligono(ext + inte[::-1], p["figura"])
    esc.poligono([(x - 14, y - 52), (x + 14, y - 52), (x + 14, y - 49), (x - 14, y - 49)], p["figura"])
    for k in (-6, -2, 2, 6):
        esc.poligono([(x + k - 0.5, y - 10), (x + k - 0.5, y - 50), (x + k + 0.5, y - 50), (x + k + 0.5, y - 10)], p["figura"])


def _urna(esc, rng, p, altura):
    """Ánfora griega."""
    x = rng.uniform(0.2, 0.8) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 8, y), (x - 13, y - 14), (x - 15, y - 28), (x - 9, y - 40), (x - 5, y - 46), (x - 8, y - 52),
                  (x + 8, y - 52), (x + 5, y - 46), (x + 9, y - 40), (x + 15, y - 28), (x + 13, y - 14), (x + 8, y)], p["figura"])
    for sgn in (-1, 1):
        esc.poligono([(x + sgn * 7, y - 46), (x + sgn * 20, y - 40), (x + sgn * 20, y - 30), (x + sgn * 14, y - 28),
                      (x + sgn * 17, y - 34), (x + sgn * 16, y - 38), (x + sgn * 8, y - 42)], p["figura"])


def _estatua(esc, rng, p, altura):
    """Dos piernas de piedra sin tronco, con la base, como un coloso caído."""
    x = rng.uniform(0.25, 0.75) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 30, y), (x - 30, y - 6), (x + 30, y - 6), (x + 30, y)], p["figura"])
    for sgn in (-1, 1):
        cx = x + sgn * 12
        esc.poligono([(cx - 8, y - 6), (cx - 7, y - 50), (cx - 3, y - 56), (cx + 7, y - 52), (cx + 8, y - 6)], p["figura"])
        esc.poligono([(cx - 12, y - 6), (cx - 12, y - 11), (cx + 12, y - 11), (cx + 12, y - 6)], p["figura"])


def _horca(esc, rng, p, altura):
    """Horca con soga."""
    x = rng.uniform(0.2, 0.8) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 2, y), (x - 2, y - 64), (x + 38, y - 64), (x + 38, y - 60), (x + 2, y - 60), (x + 2, y)], p["figura"])
    esc.poligono([(x + 2, y - 50), (x + 16, y - 61), (x + 16, y - 64), (x + 2, y - 55)], p["figura"])
    esc.poligono([(x + 33, y - 60), (x + 33, y - 40), (x + 34.5, y - 40), (x + 34.5, y - 60)], p["figura"])
    esc.circulo(x + 33.8, y - 38, 3.5, p["figura"])


def _gato(esc, rng, p, altura):
    """Gato negro sentado, de perfil."""
    x = rng.uniform(0.15, 0.85) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 14, y), (x - 11, y - 18), (x - 6, y - 28), (x - 8, y - 38), (x - 5, y - 34), (x - 1, y - 36),
                  (x + 2, y - 38), (x + 3, y - 32), (x + 3, y - 26), (x + 8, y - 14), (x + 12, y - 6), (x + 22, y - 4),
                  (x + 24, y - 9), (x + 20, y - 12), (x + 14, y - 14), (x + 12, y)], p["figura"])


def _corazon(esc, rng, p, altura):
    """Corazón grande en el cielo."""
    x, y, s = rng.uniform(0.2, 0.8) * ANCHO, rng.uniform(0.12, 0.24) * ALTO, 16
    esc.circulo(x - s * 0.5, y - s * 0.35, s * 0.6, p["sol"])
    esc.circulo(x + s * 0.5, y - s * 0.35, s * 0.6, p["sol"])
    esc.poligono([(x - s * 1.06, y - s * 0.1), (x, y + s * 1.2), (x + s * 1.06, y - s * 0.1)], p["sol"])


MOTIVOS = {
    "rosa": _rosa, "lira": _lira, "urna": _urna, "estatua": _estatua, "horca": _horca, "gato": _gato,
    "corazon": _corazon,
}

ESCALAS = {
    "horca": (1.4, "suelo"), "rosa": (1.6, "suelo"), "lira": (1.6, "suelo"), "urna": (1.6, "suelo"),
    "gato": (1.7, "suelo"), "estatua": (1.6, "suelo"), "corazon": (1.6, "centro"),
}
