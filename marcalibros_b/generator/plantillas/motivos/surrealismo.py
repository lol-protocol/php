"""Motivos del Surrealismo."""

from nucleo.escena import ALTO, suave
from ..geometria import redondear_puntos, suelo_bajo, x_al_azar


def _reloj_blando(esc, rng, p, altura):
    """Reloj derretido, colgando de una rama como una tela."""
    x = x_al_azar(rng, 0.35, 0.65)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 3, y), (x - 3, y - 70), (x + 3, y - 70), (x + 3, y)], p["figura"])
    esc.poligono([(x - 3, y - 70), (x + 26, y - 74), (x + 28, y - 70), (x + 3, y - 66)], p["figura"])
    borde = suave([(x + 6, y - 72), (x + 30, y - 60), (x + 46, y - 66), (x + 52, y - 44), (x + 44, y - 26),
                   (x + 28, y - 34), (x + 14, y - 22), (x + 4, y - 44), (x + 6, y - 72)], 4)
    esc.poligono(redondear_puntos(borde), p["figura"])
    esc.circulo(x + 28, y - 48, 3, p["sol"])
    esc.poligono([(x + 27, y - 48), (x + 27, y - 60), (x + 29, y - 60), (x + 29, y - 48)], p["sol"])
    esc.poligono([(x + 28, y - 49), (x + 38, y - 44), (x + 37, y - 42), (x + 27, y - 47)], p["sol"])


def _puerta(esc, rng, p, altura):
    """Puerta suelta en mitad del paisaje, abierta a otro cielo."""
    x = x_al_azar(rng, 0.35, 0.65)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 24, y), (x - 24, y - 96), (x + 24, y - 96), (x + 24, y)], p["figura"])
    esc.poligono([(x - 18, y), (x - 18, y - 90), (x + 18, y - 90), (x + 18, y)], p["sol"])
    esc.poligono([(x - 18, y), (x - 18, y - 90), (x - 34, y - 84), (x - 34, y + 6)], p["figura"])
    esc.circulo(x - 30, y - 44, 2, p["sol"])


def _bombin(esc, rng, p, altura):
    """Sombrero hongo flotando, como el de Magritte."""
    x, y = x_al_azar(rng, 0.35, 0.65), rng.uniform(0.14, 0.3) * ALTO
    esc.poligono(redondear_puntos([(x - 28, y + 14), (x - 28, y + 10), (x - 18, y + 6), (x - 16, y - 8), (x - 8, y - 20), (x + 8, y - 20),
                     (x + 16, y - 8), (x + 18, y + 6), (x + 28, y + 10), (x + 28, y + 14)]), p["figura"])
    esc.poligono([(x - 17, y + 4), (x + 17, y + 4), (x + 17, y + 0), (x - 17, y + 0)], p["sol"])


MOTIVOS = {
    "reloj_blando": _reloj_blando, "puerta": _puerta, "bombin": _bombin,
}

ESCALAS = {
    "reloj_blando": (2.0, "suelo"), "puerta": (1.5, "suelo"), "bombin": (1.6, "centro"),
}
