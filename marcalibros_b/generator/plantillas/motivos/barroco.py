"""Motivos del Barroco."""
import math

from nucleo.escena import ANCHO
from ..geometria import suelo_bajo, x_al_azar


def _calavera(esc, rng, p, altura):
    """Calavera de vanitas: cráneo, cuencas, nariz y mandíbula."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    esc.circulo(x, y - 40, 24, p["sol"])
    esc.poligono([(x - 14, y - 26), (x - 14, y - 6), (x + 14, y - 6), (x + 14, y - 26)], p["sol"])
    for dx in (-9, 9):
        esc.circulo(x + dx, y - 40, 6.5, p["figura"])
    esc.poligono([(x, y - 32), (x - 3.5, y - 24), (x + 3.5, y - 24)], p["figura"])
    for k in range(-2, 3):
        esc.poligono([(x + k * 5 - 0.8, y - 16), (x + k * 5 - 0.8, y - 7), (x + k * 5 + 0.8, y - 7), (x + k * 5 + 0.8, y - 16)], p["figura"])


def _reloj_arena(esc, rng, p, altura):
    """Reloj de arena entre dos bases."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    for yy in (y - 3, y - 76):
        esc.poligono([(x - 18, yy), (x - 18, yy - 5), (x + 18, yy - 5), (x + 18, yy)], p["figura"])
    esc.poligono([(x - 14, y - 8), (x + 14, y - 8), (x + 2, y - 40), (x + 14, y - 71), (x - 14, y - 71), (x - 2, y - 40)], p["sol"])
    esc.poligono([(x - 11, y - 8), (x + 11, y - 8), (x + 5, y - 22), (x - 5, y - 22)], p["figura"])
    for sgn in (-1, 1):
        esc.poligono([(x + sgn * 17 - 1, y - 8), (x + sgn * 17 - 1, y - 71), (x + sgn * 17 + 1, y - 71), (x + sgn * 17 + 1, y - 8)], p["figura"])


def _concha(esc, rng, p, altura):
    """Concha de vieira, símbolo barroco, con sus costillas."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    pts = [(x, y)]
    for k in range(0, 13):
        a = math.radians(200 + k * 11.67)
        pts.append((round(x + 36 * math.cos(a), 1), round(y - 4 + 36 * math.sin(a) * 1.1, 1)))
    esc.poligono(pts, p["figura"])
    for k in range(1, 12):
        a = math.radians(200 + k * 11.67)
        esc.poligono([(x, y - 2), (round(x + 34 * math.cos(a) - 0.8, 1), round(y - 4 + 34 * math.sin(a) * 1.1, 1)),
                      (round(x + 34 * math.cos(a) + 0.8, 1), round(y - 4 + 34 * math.sin(a) * 1.1, 1))], p["sol"])


def _laud(esc, rng, p, altura):
    """Laúd: caja ovalada, mástil largo, clavijero doblado y roseta."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    esc.circulo(x, y - 24, 22, p["figura"])
    esc.circulo(x, y - 14, 20, p["figura"])
    esc.poligono([(x - 4, y - 40), (x - 3, y - 108), (x + 3, y - 108), (x + 4, y - 40)], p["figura"])
    esc.poligono([(x - 5, y - 108), (x + 5, y - 108), (x + 14, y - 124), (x + 8, y - 128), (x, y - 114)], p["figura"])
    esc.circulo(x, y - 24, 7, p["sol"])


def _cortina(esc, rng, p, altura):
    """Cortinaje de teatro barroco a los lados y festón arriba (ambiente)."""
    for sgn, x0 in ((-1, 0), (1, ANCHO)):
        pts = [(x0, 0)]
        for k in range(0, 13):
            y = k * 20
            pts.append((round(x0 - sgn * (26 - k * 1.6 + 4 * math.sin(k * 1.3)), 1), y))
        pts += [(x0 - sgn * 4, 260), (x0, 260)]
        esc.poligono(pts, p["cerca"])
    feston = [(0, 0), (ANCHO, 0)] + [(round(ANCHO - k * ANCHO / 8, 1), round(18 + 8 * math.sin(k * math.pi), 1)) for k in range(0, 9)]
    esc.poligono(feston, p["cerca"])


def _columna(esc, rng, p, altura):
    """Columna salomónica: fuste helicoidal con capitel y basa."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 14, y), (x - 14, y - 8), (x + 14, y - 8), (x + 14, y)], p["figura"])
    esc.poligono([(x - 9, y - 8), (x - 9, y - 104), (x + 9, y - 104), (x + 9, y - 8)], p["figura"])
    for k in range(9):
        yy = y - 12 - k * 10
        esc.poligono([(x - 9, yy), (x + 9, yy - 7), (x + 9, yy - 10), (x - 9, yy - 3)], p["sol"])
    esc.poligono([(x - 14, y - 104), (x - 16, y - 112), (x + 16, y - 112), (x + 14, y - 104)], p["figura"])


MOTIVOS = {
    "calavera": _calavera, "reloj_arena": _reloj_arena, "concha": _concha, "laud": _laud, "cortina": _cortina,
    "columna": _columna,
}

ESCALAS = {
    "calavera": (1.8, "suelo"), "reloj_arena": (1.8, "suelo"), "concha": (2.0, "suelo"), "laud": (1.4, "suelo"),
    "columna": (1.6, "suelo"),
}

AMBIENTALES = {"cortina"}
