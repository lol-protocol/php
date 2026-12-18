"""Adornos de Renacimiento, Ilustración, Expresionismo, Surrealismo y Literaturas de Oriente."""

from nucleo.escena import ALTO, ANCHO
from ..geometria import arco_grueso, borde_de_marco, redondear_puntos


def _adorno_renacimiento(esc, rng, p, franja, motivo):
    """Marco de pilastras con arco de medio punto, como una hornacina."""
    esc.velo(8, 8, 18, ALTO - 8, p["figura"], 0.45, 0)
    esc.velo(ANCHO - 18, 8, ANCHO - 8, ALTO - 8, p["figura"], 0.45, 0)
    for y in (8, ALTO - 24):
        esc.velo(6, y, 20, y + 16, p["figura"], 0.55, 2)
        esc.velo(ANCHO - 20, y, ANCHO - 6, y + 16, p["figura"], 0.55, 2)
    arco_grueso(esc, ANCHO / 2, 92, 82, 6, 180, 360, p["figura"], 20)


def _adorno_ilustracion(esc, rng, p, franja, motivo):
    """Orla de perlas y filete fino, como la portada de una Enciclopedia."""
    borde_de_marco(esc, 7, 1, p["figura"], 0.7)
    for lado in (12, ALTO - 12):
        for x in range(18, ANCHO - 12, 12):
            esc.circulo(x, lado, 2, p["figura"])
    for lado in (12, ANCHO - 12):
        for y in range(30, ALTO - 20, 24):
            esc.circulo(lado, y, 1.6, p["figura"])


def _adorno_expresionismo(esc, rng, p, franja, motivo):
    """Trazos diagonales gruesos y nerviosos, como grabado en madera (xilografía)."""
    y0, y1 = (franja[1] - 10, franja[3] + 10) if franja else (-1, -1)
    for _ in range(rng.randint(9, 14)):
        x, y = rng.uniform(-10, ANCHO), rng.uniform(0.03, 0.97) * ALTO
        if y0 - 40 <= y <= y1:
            continue
        largo, g = rng.uniform(26, 70), rng.uniform(2, 5)
        esc.poligono(redondear_puntos([(x, y), (x + g, y), (x + largo * 0.55 + g, y + largo), (x + largo * 0.55, y + largo)]), p["figura"])


def _adorno_surrealismo(esc, rng, p, franja, motivo):
    """Nubes de borde duro, planas, y una sombra larga y proyectada por el motivo."""
    y0, y1 = (franja[1] - 14, franja[3] + 14) if franja else (-1, -1)
    for _ in range(rng.randint(2, 4)):
        x, y, r = rng.uniform(30, ANCHO - 30), rng.uniform(0.05, 0.8) * ALTO, rng.uniform(10, 18)
        if y0 - 30 <= y <= y1 + 10:
            continue
        for dx, dr in ((-r * 0.9, 0.8), (0, 1.0), (r * 0.9, 0.75)):
            esc.circulo(round(x + dx, 1), round(y, 1), round(r * dr, 1), p["sol"])
        esc.poligono(redondear_puntos([(x - r * 1.5, y + 2), (x + r * 1.6, y + 2), (x + r * 1.6, y + r * 0.7), (x - r * 1.5, y + r * 0.7)]), p["sol"])


def _adorno_oriente(esc, rng, p, franja, motivo):
    """Sello rojo (hanko) con marco de nubes en las esquinas y columna vertical de filete."""
    borde_de_marco(esc, 9, 1, p["figura"], 0.6)
    esc.poligono([(ANCHO - 36, ALTO - 64), (ANCHO - 16, ALTO - 64), (ANCHO - 16, ALTO - 44), (ANCHO - 36, ALTO - 44)], p["figura"])
    esc.poligono([(ANCHO - 31, ALTO - 59), (ANCHO - 21, ALTO - 59), (ANCHO - 21, ALTO - 54), (ANCHO - 31, ALTO - 54)], p["sol"])
    esc.poligono([(ANCHO - 28, ALTO - 54), (ANCHO - 24, ALTO - 54), (ANCHO - 24, ALTO - 49), (ANCHO - 28, ALTO - 49)], p["sol"])
    for cx, cy in ((22, 24), (ANCHO - 22, 24)):
        for dx, r in ((-8, 5), (0, 7), (8, 5)):
            esc.circulo(cx + dx, cy, r, p["figura"])


ADORNOS = {
    "renacimiento": _adorno_renacimiento, "ilustracion": _adorno_ilustracion, "expresionismo": _adorno_expresionismo,
    "surrealismo": _adorno_surrealismo, "oriente": _adorno_oriente,
}
