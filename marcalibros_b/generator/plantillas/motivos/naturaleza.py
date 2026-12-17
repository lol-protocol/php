"""Biblioteca de motivos: agua, cielo y plantas."""
import math

from nucleo.escena import ALTO, ANCHO


def _olas(esc, rng, p, altura):
    """Crestas de ola rizadas apiladas en el mar (solo en escenas marina)."""
    y = rng.linea + rng.uniform(60, 110)
    while y < ALTO - 30:
        w = rng.uniform(60, 110)
        x = rng.uniform(4, ANCHO - w - 4)
        esc.poligono([(x, y), (x + w * 0.35, y - 16), (x + w * 0.62, y - 22), (x + w * 0.8, y - 14),
                      (x + w * 0.68, y - 15), (x + w * 0.52, y - 9), (x + w * 0.3, y - 2)], p["sol"])
        y += rng.uniform(70, 120)


def _nube(esc, rng, p, altura):
    """Nube de bordes redondeados."""
    x, y = rng.uniform(0.15, 0.85) * ANCHO, rng.uniform(0.10, 0.24) * ALTO
    for dx, dy, r in ((-26, 4, 12), (-10, -6, 16), (10, -4, 18), (28, 4, 13), (0, 6, 14)):
        esc.circulo(round(x + dx, 1), round(y + dy, 1), r, p["sol"])
    esc.poligono([(x - 36, y + 12), (x - 36, y + 18), (x + 40, y + 18), (x + 40, y + 12)], p["sol"])


def _narcisos(esc, rng, p, altura):
    """Narcisos al pie del paisaje."""
    for _ in range(rng.randint(5, 8)):
        x = rng.uniform(12, ANCHO - 12)
        y, h = ALTO - 1, rng.uniform(40, 80)
        esc.poligono([(x - 1.2, y), (x - 1.2, y - h), (x + 1.2, y - h), (x + 1.2, y)], p["figura"])
        for k in range(6):
            a = 2 * math.pi * k / 6
            esc.circulo(round(x + 6.5 * math.cos(a), 1), round(y - h + 6.5 * math.sin(a), 1), 4.6, p["sol"])
        esc.circulo(x, y - h, 3.8, p["figura"])


def _hojas(esc, rng, p, altura):
    """Hojas que caen."""
    for _ in range(rng.randint(26, 38)):
        x, y, s = rng.uniform(0.04, 0.96) * ANCHO, rng.uniform(0.05, 0.85) * ALTO, rng.uniform(5, 9)
        a = rng.uniform(0, math.pi)
        c, sn = math.cos(a), math.sin(a)
        esc.poligono([(round(x + c * s * 1.4, 1), round(y + sn * s * 1.4, 1)),
                      (round(x - sn * s * 0.7, 1), round(y + c * s * 0.7, 1)),
                      (round(x - c * s * 1.4, 1), round(y - sn * s * 1.4, 1)),
                      (round(x + sn * s * 0.7, 1), round(y - c * s * 0.7, 1))], p["sol"])


def _barca(esc, rng, p, altura):
    """Barca de remos en el agua (solo en escenas marina)."""
    x = rng.uniform(0.15, 0.85) * ANCHO
    y = rng.linea + 24
    esc.poligono([(x - 26, y - 8), (x + 26, y - 8), (x + 16, y + 2), (x - 14, y + 2)], p["figura"])
    esc.poligono([(x - 3, y - 6), (x + 20, y - 28), (x + 22, y - 26), (x - 1, y - 4)], p["figura"])


MOTIVOS = {
    "olas": _olas, "nube": _nube, "narcisos": _narcisos, "hojas": _hojas, "barca": _barca,
}

ESCALAS = {
    "barca": (1.8, "suelo"), "nube": (1.4, "centro"),
}

FRENTE = {"olas", "narcisos", "hojas"}

AMBIENTALES = {"hojas", "olas", "narcisos"}
