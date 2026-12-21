"""Biblioteca de motivos: la muerte, el tiempo y el poder."""
import math

from nucleo.escena import ALTO, ANCHO
from ..geometria import suelo_bajo


def _reloj(esc, rng, p, altura):
    """Torre con esfera de reloj."""
    x = rng.uniform(0.2, 0.8) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 14, y), (x - 14, y - 70), (x, y - 82), (x + 14, y - 70), (x + 14, y)], p["figura"])
    esc.circulo(x, y - 54, 9, p["sol"])
    esc.poligono([(x - 0.8, y - 54), (x - 0.8, y - 61), (x + 0.8, y - 61), (x + 0.8, y - 54)], p["figura"])
    esc.poligono([(x, y - 55), (x + 5, y - 52), (x + 5, y - 53.5), (x, y - 54)], p["figura"])


def _ataud(esc, rng, p, altura):
    """Ataúd hexagonal."""
    x = rng.uniform(0.2, 0.8) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 26, y - 8), (x - 20, y - 20), (x + 20, y - 20), (x + 30, y - 12), (x + 20, y - 2), (x - 20, y - 2)], p["figura"])


def _lapidas(esc, rng, p, altura):
    """Hilera de lápidas de cabeza redondeada."""
    x0 = rng.uniform(10, 40)
    for k in range(rng.randint(4, 5)):
        x, w, h = x0 + k * rng.uniform(22, 30), rng.uniform(12, 16), rng.uniform(16, 30)
        y = suelo_bajo(altura, x)
        esc.poligono([(x - w / 2, y), (x - w / 2, y - h + 4), (x - w / 4, y - h), (x + w / 4, y - h),
                      (x + w / 2, y - h + 4), (x + w / 2, y)], p["figura"])


def _vela(esc, rng, p, altura):
    """Vela con llama y candelero."""
    x = rng.uniform(0.2, 0.8) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 14, y), (x - 10, y - 5), (x + 10, y - 5), (x + 14, y)], p["figura"])
    esc.poligono([(x - 5, y - 5), (x - 5, y - 44), (x + 5, y - 44), (x + 5, y - 5)], p["figura"])
    esc.poligono([(x, y - 66), (x + 6, y - 52), (x + 3, y - 45), (x - 3, y - 45), (x - 6, y - 52)], p["sol"])


def _espada(esc, rng, p, altura):
    """Espada clavada en el suelo."""
    x = rng.uniform(0.2, 0.8) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 3, y - 36), (x, y + 2), (x + 3, y - 36)], p["figura"])
    esc.poligono([(x - 11, y - 36), (x - 11, y - 40), (x + 11, y - 40), (x + 11, y - 36)], p["figura"])
    esc.poligono([(x - 2, y - 40), (x - 2, y - 56), (x + 2, y - 56), (x + 2, y - 40)], p["figura"])
    esc.circulo(x, y - 58, 3.4, p["figura"])


def _corona(esc, rng, p, altura):
    """Corona de cinco puntas en el cielo."""
    x, y = rng.uniform(0.2, 0.8) * ANCHO, rng.uniform(0.12, 0.24) * ALTO
    esc.poligono([(x - 24, y + 14), (x - 28, y - 14), (x - 14, y - 2), (x - 7, y - 20), (x, y - 4), (x + 7, y - 20),
                  (x + 14, y - 2), (x + 28, y - 14), (x + 24, y + 14)], p["sol"])


def _serpiente(esc, rng, p, altura):
    """Serpiente ondulante sobre el suelo."""
    x0 = rng.uniform(12, 70)
    base = suelo_bajo(altura, x0) - 4
    arriba, abajo = [], []
    for k in range(0, 41):
        x = x0 + k * 2.2
        y = base - 9 * math.sin(k / 3.2) - (7 if k > 36 else 0) * (k - 36) / 4
        g = 4.2 * (1 - k / 48) + 0.8
        arriba.append((round(x, 1), round(y - g, 1)))
        abajo.append((round(x, 1), round(y + g, 1)))
    esc.poligono(arriba + abajo[::-1], p["figura"])


MOTIVOS = {
    "reloj": _reloj, "ataud": _ataud, "lapidas": _lapidas, "vela": _vela, "serpiente": _serpiente, "espada": _espada,
    "corona": _corona,
}

ESCALAS = {
    "reloj": (1.2, "suelo"), "vela": (1.5, "suelo"), "ataud": (1.8, "suelo"), "lapidas": (1.7, "suelo"),
    "serpiente": (1.8, "suelo"), "espada": (1.7, "suelo"), "corona": (1.6, "centro"),
}
