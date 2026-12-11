"""Motivos de Romanticismo (1/2): torre, golondrinas, río, cuervo, cipreses y ruinas."""
import math

from nucleo.escena import ALTO, ANCHO


def _torre(esc, rng, p, lejos):
    """Campanario de iglesia con cuerpo, campanario escalonado y chapitel."""
    x = rng.uniform(0.25, 0.75) * ANCHO
    y = lejos(x)
    esc.poligono([
        (x - 9, y), (x - 9, y - 50), (x - 12, y - 50), (x - 12, y - 64),
        (x - 4, y - 64), (x - 4, y - 72), (x, y - 86), (x + 4, y - 72),
        (x + 4, y - 64), (x + 12, y - 64), (x + 12, y - 50), (x + 9, y - 50),
        (x + 9, y),
    ], p["figura"])


def _golondrinas(esc, rng, p, lejos):
    """Tres a cinco golondrinas en el cielo, guiño a las Rimas."""
    for _ in range(rng.randint(4, 7)):
        x = rng.uniform(0.15, 0.85) * ANCHO
        y = rng.uniform(0.12, 0.45) * ALTO
        s = rng.uniform(14, 22)
        esc.poligono([(x - s, y - s * 0.45), (x, y), (x + s, y - s * 0.45), (x, y - s * 0.25)], p["figura"])


def _rio(esc, rng, p, lejos):
    """Banda de orilla de río en la base, con borde ondulado y grosor fijo."""
    fase = rng.uniform(0, 2 * math.pi)
    arriba = [(x, round(0.93 * ALTO + 5 * math.sin(x / 20 + fase), 1)) for x in range(0, ANCHO + 1, 20)]
    abajo = [(x, round(y + 14, 1)) for x, y in reversed(arriba)]
    esc.poligono(arriba + abajo, p["lejos"])


def _cuervo(esc, rng, p, altura):
    """Cuervo grande en el cielo, con las alas abiertas."""
    x, y, s = rng.uniform(0.2, 0.8) * ANCHO, rng.uniform(0.10, 0.24) * ALTO, rng.uniform(26, 34)
    esc.poligono([(x - s, y - s * 0.55), (x - s * 0.4, y - s * 0.2), (x - s * 0.15, y - s * 0.5),
                  (x, y - s * 0.05), (x + s * 0.15, y - s * 0.5), (x + s * 0.4, y - s * 0.2),
                  (x + s, y - s * 0.55), (x + s * 0.55, y + s * 0.1), (x + s * 0.12, y + s * 0.18),
                  (x + s * 0.2, y + s * 0.32), (x - s * 0.2, y + s * 0.32), (x - s * 0.12, y + s * 0.18),
                  (x - s * 0.55, y + s * 0.1)], p["figura"])


def _cipres(esc, rng, p, altura):
    """Grupo de cipreses altos y estrechos."""
    x0 = rng.uniform(0.15, 0.8) * ANCHO
    for _ in range(rng.randint(2, 4)):
        x = x0 + rng.uniform(-40, 40)
        y, h = altura(x) + 6, rng.uniform(48, 70)
        esc.poligono([(x, y), (x - 6, y - h * 0.4), (x - 4, y - h * 0.8), (x, y - h),
                      (x + 4, y - h * 0.8), (x + 6, y - h * 0.4)], p["figura"])


def _ruinas(esc, rng, p, altura):
    """Columnas rotas de distinta altura y un resto de dintel."""
    x0 = rng.uniform(0.2, 0.75) * ANCHO
    for k in range(4):
        x, h = x0 + k * 26, rng.uniform(22, 52)
        y = altura(x) + 4
        esc.poligono([(x - 6, y), (x - 6, y - h), (x - 3, y - h - 4), (x + 4, y - h + 2), (x + 6, y - h), (x + 6, y)], p["figura"])
    y = altura(x0 + 39) + 4
    esc.poligono([(x0 - 8, y - 60), (x0 + 60, y - 62), (x0 + 60, y - 54), (x0 - 8, y - 52)], p["figura"])


MOTIVOS = {
    "cuervo": _cuervo, "cipres": _cipres, "ruinas": _ruinas, "torre": _torre, "golondrinas": _golondrinas,
    "rio": _rio,
}

ESCALAS = {
    "torre": (1.2, "suelo"), "ruinas": (1.5, "suelo"), "cipres": (1.3, "suelo"), "cuervo": (1.5, "centro"),
}

FRENTE = {"rio"}

AMBIENTALES = {"golondrinas", "rio"}
