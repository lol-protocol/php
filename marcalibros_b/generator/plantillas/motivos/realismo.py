"""Motivos del Realismo."""
import math

from nucleo.escena import ANCHO
from ..geometria import suelo_bajo, x_al_azar


def _chimeneas(esc, rng, p, altura):
    """Fábrica: tres chimeneas altas con humo, sobre una nave baja."""
    x0 = x_al_azar(rng, 0.3, 0.6)
    y = suelo_bajo(altura, x0)
    esc.poligono([(x0 - 34, y), (x0 - 34, y - 22), (x0 - 22, y - 30), (x0 - 10, y - 22), (x0 + 6, y - 30),
                  (x0 + 22, y - 22), (x0 + 40, y - 30), (x0 + 40, y)], p["figura"])
    for k, h in enumerate((84, 100, 70)):
        x = x0 - 22 + k * 24
        esc.poligono([(x - 4, y - 22), (x - 3, y - h), (x + 3, y - h), (x + 4, y - 22)], p["figura"])
        for dy, r in ((h + 8, 6), (h + 20, 8), (h + 34, 10)):
            esc.circulo(round(x + 4 * (dy - h) / 20, 1), round(y - dy, 1), r, p["sol"])


def _farola(esc, rng, p, altura):
    """Farola de gas con el cristal encendido."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 6, y), (x - 3, y - 10), (x - 1.5, y - 90), (x + 1.5, y - 90), (x + 3, y - 10), (x + 6, y)], p["figura"])
    esc.poligono([(x - 9, y - 90), (x - 7, y - 112), (x, y - 120), (x + 7, y - 112), (x + 9, y - 90)], p["figura"])
    esc.poligono([(x - 6, y - 93), (x - 5, y - 109), (x + 5, y - 109), (x + 6, y - 93)], p["sol"])


def _carruaje(esc, rng, p, altura):
    """Coche de caballos de perfil: caja, capota y dos ruedas."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 34, y - 14), (x - 34, y - 46), (x - 28, y - 56), (x + 14, y - 56), (x + 20, y - 46),
                  (x + 34, y - 46), (x + 34, y - 14)], p["figura"])
    esc.poligono([(x - 26, y - 44), (x - 26, y - 52), (x + 10, y - 52), (x + 10, y - 44)], p["sol"])
    for dx in (-20, 20):
        esc.circulo(x + dx, y - 10, 13, p["figura"])
        esc.circulo(x + dx, y - 10, 5, p["sol"])
    esc.poligono([(x + 34, y - 36), (x + 58, y - 26), (x + 56, y - 22), (x + 34, y - 30)], p["figura"])


def _skyline(esc, rng, p, altura):
    """Línea de edificios de una ciudad, con ventanas encendidas."""
    x0 = rng.uniform(6, 40)
    x = x0
    while x < ANCHO - 12:
        w, h = rng.uniform(16, 30), rng.uniform(46, 120)
        y = suelo_bajo(altura, x + w / 2)
        esc.poligono([(x, y), (x, y - h), (x + w, y - h), (x + w, y)], p["figura"])
        for fila in range(int(h // 22)):
            if rng.random() < 0.6:
                vx = x + rng.uniform(3, w - 8)
                esc.poligono([(vx, y - 10 - fila * 22), (vx, y - 17 - fila * 22), (vx + 4, y - 17 - fila * 22),
                              (vx + 4, y - 10 - fila * 22)], p["sol"])
        x += w + rng.uniform(2, 8)


def _tren(esc, rng, p, altura):
    """Locomotora de vapor de perfil con su penacho de humo."""
    x = x_al_azar(rng, 0.35, 0.65)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 40, y - 12), (x - 40, y - 46), (x - 20, y - 46), (x - 20, y - 36), (x + 34, y - 36),
                  (x + 34, y - 12)], p["figura"])
    esc.poligono([(x + 18, y - 36), (x + 18, y - 56), (x + 26, y - 56), (x + 28, y - 62), (x + 14, y - 62),
                  (x + 16, y - 56)], p["figura"])
    esc.poligono([(x + 34, y - 12), (x + 46, y - 6), (x + 46, y)], p["figura"])
    for dx in (-26, -6, 14, 28):
        esc.circulo(x + dx, y - 8, 7, p["figura"])
    for dx, dy, r in ((20, -76, 7), (28, -90, 10), (40, -108, 13)):
        esc.circulo(round(x + dx, 1), round(y + dy, 1), r, p["sol"])


def _molino(esc, rng, p, altura):
    """Molino de viento: torre troncocónica y cuatro aspas."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 14, y), (x - 8, y - 56), (x + 8, y - 56), (x + 14, y)], p["figura"])
    esc.poligono([(x - 10, y - 56), (x, y - 70), (x + 10, y - 56)], p["figura"])
    cx, cy = x, y - 58
    for k in range(4):
        a = math.radians(45 + 90 * k)
        c, s = math.cos(a), math.sin(a)
        esc.poligono([(round(cx + c * 6 - s * 2, 1), round(cy + s * 6 + c * 2, 1)),
                      (round(cx + c * 52 - s * 2, 1), round(cy + s * 52 + c * 2, 1)),
                      (round(cx + c * 52 + s * 6, 1), round(cy + s * 52 - c * 6, 1)),
                      (round(cx + c * 6 + s * 6, 1), round(cy + s * 6 - c * 6, 1))], p["figura"])


MOTIVOS = {
    "chimeneas": _chimeneas, "farola": _farola, "carruaje": _carruaje, "skyline": _skyline, "tren": _tren,
    "molino": _molino,
}

ESCALAS = {
    "chimeneas": (1.3, "suelo"), "farola": (1.3, "suelo"), "carruaje": (1.5, "suelo"), "skyline": (1.0, "suelo"),
    "tren": (1.5, "suelo"), "molino": (1.4, "suelo"),
}
