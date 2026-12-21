"""Motivos del Gótico."""

from nucleo.escena import ALTO, ANCHO, bezier, mover, suave
from ..geometria import suelo_bajo


def _murcielago(esc, x, y, s, color):
    mitad = [(0, 0), (0.3, -0.35), (0.6, -0.2), (1.0, -0.55), (0.85, 0), (0.6, 0.1), (0.35, 0.05), (0.15, 0.25)]
    izq = [(round(x - dx * s, 1), round(y + dy * s, 1)) for dx, dy in mitad]
    der = [(round(x + dx * s, 1), round(y + dy * s, 1)) for dx, dy in reversed(mitad)]
    esc.poligono(izq + [(x, round(y + 0.1 * s, 1))] + der, color)


def _murcielagos(esc, rng, p, altura):
    """Bandada de murciélagos en el cielo alto."""
    for _ in range(rng.randint(5, 8)):
        _murcielago(esc, rng.uniform(0.12, 0.88) * ANCHO, rng.uniform(0.06, 0.27) * ALTO, rng.uniform(13, 24), p["figura"])


def _gargola(esc, rng, p, altura):
    """Gárgola agazapada sobre un pedestal: alas plegadas, cuernos, hocico y garras."""
    x = rng.uniform(0.3, 0.7) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono(mover([(-26, 0), (-26, -9), (-23, -12), (23, -12), (26, -9), (26, 0)], x, y), p["figura"])
    cuerpo = [(-20, -12), (-24, -22), (-27, -34), (-22, -44), (-36, -72), (-27, -57), (-21, -78), (-14, -59), (-6, -74), (-3, -52),
              (0, -45), (1, -52), (-1, -64), (5, -54), (9, -55), (13, -66), (14, -54), (21, -53), (31, -47), (29, -40),
              (21, -40), (18, -34), (17, -26), (23, -19), (27, -12)]
    esc.poligono(mover(cuerpo, x, y), p["figura"])


def _lobo(esc, rng, p, altura):
    """Lobo sentado que aúlla a la luna: cola caída, lomo arqueado, cabeza alzada."""
    x = rng.uniform(0.3, 0.7) * ANCHO
    y = suelo_bajo(altura, x)
    lomo = suave([(-24, -26), (-14, -38), (-2, -46), (6, -56), (10, -68)], 3)
    cabeza = [(8, -76), (10, -86), (14, -80), (17, -92), (20, -83), (22, -80)] + bezier((22, -80), (34, -88), (44, -98), 4) \
        + [(42, -92), (30, -80), (24, -74)]
    pecho = suave([(24, -74), (20, -64), (22, -50), (20, -34), (19, 0)], 3)
    patas = [(12, 0), (11, -26), (6, -30), (5, -16), (3, 0), (-6, 0), (-8, -8), (-14, -4), (-12, 0), (-22, 0)]
    cola = [(-30, -4), (-40, -2), (-46, -4), (-42, -10), (-32, -12), (-28, -20)]
    esc.poligono(mover(lomo + cabeza + pecho + patas + cola, x, y), p["figura"])


def _mansion(esc, rng, p, altura):
    """Casa encantada: cuerpo con tejado empinado, torre lateral y ventanas encendidas."""
    x = rng.uniform(0.3, 0.7) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 36, y), (x - 36, y - 46), (x - 40, y - 46), (x, y - 92), (x + 40, y - 46), (x + 36, y - 46), (x + 36, y)], p["figura"])
    esc.poligono([(x - 54, y), (x - 54, y - 70), (x - 60, y - 70), (x - 45, y - 100), (x - 30, y - 70), (x - 36, y - 70), (x - 36, y)], p["figura"])
    for dx, dy in ((-20, 24), (6, 24), (-48, 48), (-2, 62)):
        esc.poligono([(x + dx, y - dy), (x + dx, y - dy - 10), (x + dx + 7, y - dy - 10), (x + dx + 7, y - dy)], p["sol"])


def _ventana_gotica(esc, rng, p, altura):
    """Ventana ojival iluminada, con parteluz y rosetón."""
    x = rng.uniform(0.3, 0.7) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 24, y), (x - 24, y - 70), (x - 14, y - 96), (x, y - 112), (x + 14, y - 96), (x + 24, y - 70), (x + 24, y)], p["figura"])
    esc.poligono([(x - 16, y - 6), (x - 16, y - 68), (x - 9, y - 88), (x, y - 100), (x + 9, y - 88), (x + 16, y - 68), (x + 16, y - 6)], p["sol"])
    esc.poligono([(x - 1.5, y - 6), (x - 1.5, y - 100), (x + 1.5, y - 100), (x + 1.5, y - 6)], p["figura"])
    esc.poligono([(x - 16, y - 50), (x + 16, y - 50), (x + 16, y - 47), (x - 16, y - 47)], p["figura"])


def _encapuchado(esc, rng, p, altura):
    """Figura envuelta en una capa con capucha."""
    x = rng.uniform(0.3, 0.7) * ANCHO
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 20, y), (x - 14, y - 34), (x - 11, y - 56), (x - 6, y - 68), (x, y - 72), (x + 6, y - 68),
                  (x + 11, y - 56), (x + 14, y - 34), (x + 20, y)], p["figura"])


MOTIVOS = {
    "murcielagos": _murcielagos, "gargola": _gargola, "mansion": _mansion, "ventana_gotica": _ventana_gotica,
    "lobo": _lobo, "encapuchado": _encapuchado,
}

ESCALAS = {
    "gargola": (1.7, "suelo"), "mansion": (1.3, "suelo"), "ventana_gotica": (1.5, "suelo"), "lobo": (1.8, "suelo"),
    "encapuchado": (1.6, "suelo"),
}

AMBIENTALES = {"murcielagos"}
