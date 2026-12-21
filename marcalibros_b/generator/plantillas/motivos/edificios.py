"""Biblioteca de motivos: edificios y construcciones."""
import math

from nucleo.escena import ANCHO
from ..geometria import suelo_bajo


def _organo(esc, rng, p, altura):
    """Tubos de órgano de distinta altura sobre una caja."""
    x0, y = rng.uniform(0.2, 0.75) * ANCHO, suelo_bajo(altura, 0)
    y = suelo_bajo(altura, x0)
    esc.poligono([(x0 - 4, y), (x0 - 4, y - 8), (x0 + 66, y - 8), (x0 + 66, y)], p["figura"])
    for k in range(8):
        h = 26 + 7 * abs(3.5 - k) * 1.3 + rng.uniform(0, 6)
        x = x0 + k * 8.5
        esc.poligono([(x, y - 8), (x, y - 8 - h), (x + 3.5, y - 12 - h), (x + 7, y - 8 - h), (x + 7, y - 8)], p["figura"])


def _fuente(esc, rng, p, altura):
    """Fuente de pilón con surtidor."""
    x = rng.uniform(0.2, 0.8) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 22, y - 12), (x + 22, y - 12), (x + 14, y - 3), (x + 6, y - 3), (x + 6, y - 14), (x - 6, y - 14),
                  (x - 6, y - 3), (x - 14, y - 3)], p["figura"])
    esc.poligono([(x - 1.5, y - 14), (x - 7, y - 44), (x, y - 52), (x + 7, y - 44), (x + 1.5, y - 14)], p["sol"])


def _puente(esc, rng, p, altura):
    """Puente de piedra de tres arcos."""
    xc = rng.uniform(0.25, 0.75) * ANCHO
    r, pila, n = 17, 8, 3
    ancho = n * 2 * r + (n + 1) * pila
    x0, x1 = xc - ancho / 2, xc + ancho / 2
    yb = suelo_bajo(altura, xc) + 6
    yd = yb - 36
    pts = [(x0, yb), (x0, yd), (x1, yd), (x1, yb)]
    for k in range(n - 1, -1, -1):
        cx = x0 + pila + r + k * (2 * r + pila)
        pts += [(round(cx + r * math.cos(a * math.pi / 8), 1), round(yb - r * 1.1 * math.sin(a * math.pi / 8), 1))
                for a in range(0, 9)]
    esc.poligono(pts, p["figura"])


def _faro(esc, rng, p, altura):
    """Faro con haz de luz (solo en escenas marina)."""
    x = rng.uniform(0.15, 0.85) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 8, y), (x - 5, y - 52), (x + 5, y - 52), (x + 8, y)], p["figura"])
    esc.poligono([(x - 7, y - 52), (x - 7, y - 60), (x + 7, y - 60), (x + 7, y - 52)], p["sol"])
    esc.poligono([(x - 9, y - 60), (x, y - 70), (x + 9, y - 60)], p["figura"])
    esc.poligono([(x + 8, y - 57), (x + 130, y - 76), (x + 130, y - 38)], p["sol"])


def _arco(esc, rng, p, altura):
    """Arco gótico en ruinas."""
    x = rng.uniform(0.2, 0.8) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 32, y), (x - 32, y - 52), (x - 24, y - 70), (x - 10, y - 82), (x, y - 86), (x + 10, y - 82),
                  (x + 24, y - 70), (x + 32, y - 52), (x + 32, y), (x + 20, y), (x + 20, y - 50), (x + 12, y - 64),
                  (x, y - 72), (x - 12, y - 64), (x - 20, y - 50), (x - 20, y)], p["figura"])


def _horreo(esc, rng, p, altura):
    """Hórreo gallego: caja alargada sobre pies, tejado a dos aguas y cruz."""
    x = rng.uniform(0.15, 0.8) * ANCHO
    y = suelo_bajo(altura, x)
    for dx in (-30, -12, 12, 30):
        esc.poligono([(x + dx - 2, y), (x + dx - 2, y - 12), (x + dx + 2, y - 12), (x + dx + 2, y)], p["figura"])
    esc.poligono([(x - 38, y - 12), (x - 38, y - 30), (x + 38, y - 30), (x + 38, y - 12)], p["figura"])
    esc.poligono([(x - 42, y - 30), (x, y - 46), (x + 42, y - 30)], p["figura"])
    esc.poligono([(x + 40, y - 38), (x + 40, y - 56), (x + 42, y - 56), (x + 42, y - 38)], p["figura"])
    esc.poligono([(x + 36, y - 50), (x + 36, y - 52), (x + 46, y - 52), (x + 46, y - 50)], p["figura"])


def _barricada(esc, rng, p, altura):
    """Barricada de tablones y ruedas con una bandera."""
    x0 = rng.uniform(0.2, 0.7) * ANCHO
    y = suelo_bajo(altura, x0)
    pts, x = [(x0, y)], x0
    while x < x0 + 120:
        x += rng.uniform(8, 16)
        pts.append((round(x, 1), round(y - rng.uniform(16, 34), 1)))
    pts.append((x, y))
    esc.poligono(pts, p["figura"])
    px = x0 + 60
    esc.poligono([(px, y - 30), (px, y - 74), (px + 1.8, y - 74), (px + 1.8, y - 30)], p["figura"])
    esc.poligono([(px + 1.8, y - 74), (px + 26, y - 68), (px + 1.8, y - 60)], p["sol"])


MOTIVOS = {
    "organo": _organo, "fuente": _fuente, "puente": _puente, "faro": _faro, "arco": _arco, "horreo": _horreo,
    "barricada": _barricada,
}

ESCALAS = {
    "arco": (1.25, "suelo"), "faro": (1.2, "suelo"), "organo": (1.4, "suelo"), "horreo": (1.5, "suelo"),
    "puente": (1.5, "suelo"), "fuente": (1.6, "suelo"), "barricada": (1.5, "suelo"),
}
