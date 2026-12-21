"""Motivos del Modernismo."""
import math

from nucleo.escena import ALTO, ANCHO
from ..geometria import suelo_bajo, x_al_azar


def _cisne(esc, rng, p, altura):
    """Cisne sobre el agua: cuello en S, cuerpo y pico."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    cuello = [(x - 22, y - 16), (x - 24, y - 30), (x - 18, y - 44), (x - 22, y - 58), (x - 14, y - 68), (x - 6, y - 64),
              (x - 12, y - 56), (x - 10, y - 44), (x - 16, y - 30), (x - 12, y - 18)]
    esc.poligono(cuello, p["figura"])
    esc.poligono([(x - 30, y - 12), (x - 20, y - 24), (x + 10, y - 26), (x + 34, y - 36), (x + 28, y - 14), (x + 10, y - 4),
                  (x - 18, y - 4)], p["figura"])
    esc.poligono([(x - 14, y - 68), (x - 3, y - 66), (x - 14, y - 63)], p["sol"])


def _nenufar(esc, rng, p, altura):
    """Hojas de nenúfar y una flor, en el agua del primer término (ambiente)."""
    for _ in range(rng.randint(3, 5)):
        x, y = rng.uniform(26, ANCHO - 26), rng.uniform(0.93, 0.99) * ALTO
        esc.poligono([(round(x + 22 * math.cos(a), 1), round(y + 6 * math.sin(a), 1))
                      for a in [i * math.pi / 8 for i in range(16)]], p["figura"])
    x, y = rng.uniform(40, ANCHO - 40), rng.uniform(0.94, 0.98) * ALTO
    for dx, dy in ((-7, 0), (7, 0), (-3.5, -6), (3.5, -6), (0, -9)):
        esc.circulo(round(x + dx, 1), round(y + dy, 1), 4.6, p["sol"])


def _libelula(esc, rng, p, altura):
    """Libélula en vuelo, con sus cuatro alas."""
    x, y = x_al_azar(rng, 0.3, 0.7), rng.uniform(0.1, 0.24) * ALTO
    esc.poligono([(x - 2, y - 14), (x + 2, y - 14), (x + 1.5, y + 28), (x, y + 34), (x - 1.5, y + 28)], p["figura"])
    for sgn in (-1, 1):
        for dy, ln in ((-8, 30), (2, 26)):
            esc.poligono([(x, y + dy), (round(x + sgn * ln, 1), round(y + dy - 6, 1)), (round(x + sgn * ln * 0.9, 1), round(y + dy + 4, 1))], p["sol"])


def _lirio(esc, rng, p, altura):
    """Lirio (iris): tallo, hojas en espada y tres pétalos."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 1.5, y), (x - 1.5, y - 70), (x + 1.5, y - 70), (x + 1.5, y)], p["figura"])
    esc.poligono([(x - 2, y), (x - 20, y - 46), (x - 14, y - 44), (x, y - 8)], p["figura"])
    esc.poligono([(x + 2, y), (x + 20, y - 40), (x + 14, y - 38), (x, y - 8)], p["figura"])
    esc.poligono([(x, y - 70), (x - 14, y - 96), (x - 6, y - 100), (x, y - 84)], p["sol"])
    esc.poligono([(x, y - 70), (x + 14, y - 96), (x + 6, y - 100), (x, y - 84)], p["sol"])
    esc.poligono([(x, y - 70), (x - 6, y - 88), (x, y - 104), (x + 6, y - 88)], p["sol"])


def _pavo_real(esc, rng, p, altura):
    """Pavo real con la cola abierta en abanico y los ocelos."""
    x = x_al_azar(rng, 0.4, 0.6)
    y = suelo_bajo(altura, x)
    for k in range(9):
        a = math.radians(200 + k * 17.5)
        c, s = math.cos(a), math.sin(a)
        esc.poligono([(round(x - s * 3, 1), round(y - 24 + c * 3, 1)), (round(x + c * 70 - s * 5, 1), round(y - 24 + s * 70 + c * 5, 1)),
                      (round(x + c * 70 + s * 5, 1), round(y - 24 + s * 70 - c * 5, 1)), (round(x + s * 3, 1), round(y - 24 - c * 3, 1))], p["figura"])
        esc.circulo(round(x + c * 64, 1), round(y - 24 + s * 64, 1), 3.4, p["sol"])
    esc.poligono([(x - 8, y), (x - 6, y - 26), (x, y - 36), (x + 6, y - 26), (x + 8, y)], p["figura"])
    esc.circulo(x, y - 40, 4.5, p["figura"])


MOTIVOS = {
    "cisne": _cisne, "nenufar": _nenufar, "libelula": _libelula, "lirio": _lirio, "pavo_real": _pavo_real,
}

ESCALAS = {
    "cisne": (1.7, "suelo"), "libelula": (1.6, "centro"), "lirio": (1.6, "suelo"), "pavo_real": (1.1, "suelo"),
}

FRENTE = {"nenufar"}

AMBIENTALES = {"nenufar"}
