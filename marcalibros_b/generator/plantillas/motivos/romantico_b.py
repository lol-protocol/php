"""Motivos de Romanticismo (2/2): velero, castillo, árbol, catedral, rayo, cruz y estrellas."""

from nucleo.escena import ALTO, ANCHO


def _velero(esc, rng, p, altura):
    """Velero en el agua (solo en escenas marina)."""
    x = rng.uniform(0.15, 0.85) * ANCHO
    y = rng.linea + 22
    esc.poligono([(x - 26, y), (x + 26, y), (x + 18, y + 9), (x - 18, y + 9)], p["figura"])
    esc.poligono([(x - 1, y - 2), (x - 1, y - 48), (x - 20, y - 4)], p["figura"])
    esc.poligono([(x + 3, y - 2), (x + 3, y - 38), (x + 20, y - 4)], p["figura"])


def _castillo(esc, rng, p, altura):
    """Castillo con muralla almenada y dos torres."""
    x = rng.uniform(0.2, 0.8) * ANCHO
    y = altura(x) + 3
    pts = [(x - 44, y), (x - 44, y - 40), (x - 38, y - 40), (x - 38, y - 34), (x - 32, y - 34), (x - 32, y - 40),
           (x - 26, y - 40), (x - 26, y - 28), (x - 14, y - 28), (x - 14, y - 58), (x - 8, y - 58), (x - 8, y - 52),
           (x - 2, y - 52), (x - 2, y - 58), (x + 4, y - 58), (x + 4, y - 28), (x + 26, y - 28), (x + 26, y - 40),
           (x + 32, y - 40), (x + 32, y - 34), (x + 38, y - 34), (x + 38, y - 40), (x + 44, y - 40), (x + 44, y)]
    esc.poligono(pts, p["figura"])


def _arbol(esc, rng, p, altura):
    """Árbol solitario de copa redonda."""
    x = rng.uniform(0.15, 0.85) * ANCHO
    y, r = altura(x) + 3, rng.uniform(20, 28)
    esc.poligono([(x - 3, y), (x - 2, y - r * 1.2), (x + 2, y - r * 1.2), (x + 3, y)], p["figura"])
    esc.circulo(x, y - r * 1.7, r, p["figura"])


def _catedral(esc, rng, p, altura):
    """Fachada gótica con dos torres de remate puntiagudo."""
    x = rng.uniform(0.25, 0.8) * ANCHO
    y = altura(x) + 3
    esc.poligono([(x - 30, y), (x - 30, y - 54), (x - 24, y - 54), (x - 19, y - 78), (x - 14, y - 54),
                  (x - 8, y - 54), (x - 8, y - 44), (x + 8, y - 44), (x + 8, y - 54), (x + 14, y - 54),
                  (x + 19, y - 78), (x + 24, y - 54), (x + 30, y - 54), (x + 30, y)], p["figura"])


def _rayo(esc, rng, p, altura):
    """Rayo en zigzag que cae del cielo."""
    x = rng.uniform(0.15, 0.85) * ANCHO
    esc.poligono([(x, 0), (x + 10, 0), (x + 3, 34), (x + 14, 34), (x - 8, 92), (x - 2, 46), (x - 12, 46)], p["sol"])


def _cruz(esc, rng, p, altura):
    """Cruz sobre un montículo."""
    x = rng.uniform(0.2, 0.8) * ANCHO
    y = altura(x) + 3
    esc.poligono([(x - 2, y), (x - 2, y - 30), (x - 9, y - 30), (x - 9, y - 35), (x - 2, y - 35), (x - 2, y - 46),
                  (x + 2, y - 46), (x + 2, y - 35), (x + 9, y - 35), (x + 9, y - 30), (x + 2, y - 30), (x + 2, y)], p["figura"])


def _estrellas(esc, rng, p, altura):
    """Estrellas dispersas por el cielo."""
    for _ in range(rng.randint(30, 46)):
        esc.circulo(round(rng.uniform(0.04, 0.96) * ANCHO, 1), round(rng.uniform(0.04, 0.55) * ALTO, 1),
                    round(rng.uniform(1.2, 2.8), 1), p["sol"])


MOTIVOS = {
    "velero": _velero, "castillo": _castillo, "arbol": _arbol, "catedral": _catedral, "rayo": _rayo, "cruz": _cruz,
    "estrellas": _estrellas,
}

ESCALAS = {
    "catedral": (1.3, "suelo"), "castillo": (1.5, "suelo"), "cruz": (1.7, "suelo"), "arbol": (1.6, "suelo"),
    "velero": (1.6, "suelo"), "rayo": (1.3, "arriba"),
}

AMBIENTALES = {"estrellas"}
