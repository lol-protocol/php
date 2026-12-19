"""Motivos del Clasicismo."""
import math

from nucleo.escena import ALTO
from ..geometria import suelo_bajo, x_al_azar


def _templo(esc, rng, p, altura):
    """Templo griego: escalinata, seis columnas, arquitrabe y frontón."""
    x = x_al_azar(rng, 0.4, 0.6)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 44, y), (x - 44, y - 6), (x + 44, y - 6), (x + 44, y)], p["figura"])
    esc.poligono([(x - 40, y - 6), (x - 40, y - 12), (x + 40, y - 12), (x + 40, y - 6)], p["figura"])
    for k in range(6):
        cx = x - 33 + k * 13.2
        esc.poligono([(cx - 3, y - 12), (cx - 3, y - 62), (cx + 3, y - 62), (cx + 3, y - 12)], p["figura"])
    esc.poligono([(x - 42, y - 62), (x - 42, y - 70), (x + 42, y - 70), (x + 42, y - 62)], p["figura"])
    esc.poligono([(x - 44, y - 70), (x, y - 96), (x + 44, y - 70)], p["figura"])
    esc.poligono([(x - 20, y - 72), (x, y - 88), (x + 20, y - 72)], p["sol"])


def _laurel(esc, rng, p, altura):
    """Corona de laurel: anillo de hojas, en el cielo."""
    x, y = x_al_azar(rng, 0.35, 0.65), rng.uniform(0.12, 0.24) * ALTO
    r = 30
    for k in range(18):
        a = 2 * math.pi * k / 18
        for lado in (-1, 1):
            cx, cy = x + r * math.cos(a), y + r * math.sin(a)
            t = a + math.pi / 2 + lado * 0.5
            esc.poligono([(round(cx, 1), round(cy, 1)), (round(cx + 12 * math.cos(t) - 3 * math.sin(t), 1), round(cy + 12 * math.sin(t) + 3 * math.cos(t), 1)),
                          (round(cx + 16 * math.cos(t), 1), round(cy + 16 * math.sin(t), 1)), (round(cx + 12 * math.cos(t) + 3 * math.sin(t), 1), round(cy + 12 * math.sin(t) - 3 * math.cos(t), 1))], p["figura"] if k % 2 else p["sol"])


def _caballo(esc, rng, p, altura):
    """Caballo de pie, de perfil (el de Troya, en silueta)."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 30, y), (x - 28, y - 30), (x - 34, y - 52), (x - 26, y - 58), (x - 14, y - 52), (x - 4, y - 68), (x + 4, y - 96),
                  (x + 16, y - 100), (x + 22, y - 90), (x + 14, y - 86), (x + 10, y - 66), (x + 24, y - 52), (x + 30, y - 30),
                  (x + 28, y), (x + 20, y), (x + 20, y - 24), (x + 4, y - 30), (x - 8, y - 30), (x - 10, y), (x - 20, y), (x - 22, y - 28)], p["figura"])


def _escudo(esc, rng, p, altura):
    """Escudo redondo (áspide) con embrazadura y ombligo, sobre un soporte."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 2, y), (x - 2, y - 24), (x + 2, y - 24), (x + 2, y)], p["figura"])
    esc.circulo(x, y - 52, 30, p["figura"])
    esc.circulo(x, y - 52, 22, p["sol"])
    esc.circulo(x, y - 52, 14, p["figura"])
    esc.circulo(x, y - 52, 5, p["sol"])


MOTIVOS = {
    "templo": _templo, "laurel": _laurel, "caballo": _caballo, "escudo": _escudo,
}

ESCALAS = {
    "templo": (1.6, "suelo"), "laurel": (1.5, "centro"), "caballo": (1.3, "suelo"), "escudo": (1.6, "suelo"),
}
