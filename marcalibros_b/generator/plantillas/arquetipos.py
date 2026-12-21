"""Arquetipos de composición: cómo se disponen las capas de paisaje."""

from nucleo.escena import ALTO, ANCHO
from .geometria import altura_de_colina, colina_nueva, puntos_de_colina


def _arq_colinas(esc, rng, p, colocar):
    lejos = colina_nueva(rng, 0.76, 34)
    cerca = colina_nueva(rng, 0.86, 40)
    esc.poligono(puntos_de_colina(lejos), p["lejos"])
    altura = lambda x: altura_de_colina(lejos, x)
    colocar(altura)
    esc.poligono(puntos_de_colina(cerca), p["cerca"])


def _picos(rng, base, alto_min, alto_max, ancho_min, ancho_max):
    """Cordillera como lista de vértices (zigzag) cerrada por la base."""
    base += rng.nivel * ALTO
    puntos, x = [(0, base)], 0.0
    while x < ANCHO:
        x += rng.uniform(ancho_min, ancho_max)
        puntos.append((round(x, 1), round(base - rng.uniform(alto_min, alto_max), 1)))
        x += rng.uniform(ancho_min, ancho_max) * 0.6
        puntos.append((round(x, 1), round(base - rng.uniform(0, alto_min * 0.4), 1)))
    return puntos


def _interp(puntos, x):
    for (x0, y0), (x1, y1) in zip(puntos, puntos[1:]):
        if x0 <= x <= x1 and x1 > x0:
            return y0 + (y1 - y0) * (x - x0) / (x1 - x0)
    return puntos[-1][1]


def _arq_montanas(esc, rng, p, colocar):
    lejos = _picos(rng, 0.82 * ALTO, 110, 260, 50, 100)
    cerca = _picos(rng, 0.93 * ALTO, 40, 110, 40, 80)
    esc.poligono(lejos + [(lejos[-1][0], ALTO), (0, ALTO)], p["lejos"])
    colocar(lambda x: _interp(cerca, x))
    esc.poligono(cerca + [(cerca[-1][0], ALTO), (0, ALTO)], p["cerca"])


def _arq_llanura(esc, rng, p, colocar):
    lejos = colina_nueva(rng, 0.80, 8)
    cerca = colina_nueva(rng, 0.92, 12)
    esc.poligono(puntos_de_colina(lejos), p["lejos"])
    # línea de álamos en el horizonte
    for _ in range(rng.randint(3, 5)):
        x = rng.uniform(0.1, 0.9) * ANCHO
        y, h = altura_de_colina(lejos, x), rng.uniform(46, 86)
        esc.poligono([(x - 5, y), (x - 7, y - h * 0.5), (x, y - h), (x + 7, y - h * 0.5), (x + 5, y)], p["cerca"])
    colocar(lambda x: altura_de_colina(lejos, x))
    esc.poligono(puntos_de_colina(cerca), p["cerca"])


def _arq_marina(esc, rng, p, colocar):
    cabo = colina_nueva(rng, 0.72, 20)
    linea = (0.79 + rng.nivel * 0.5) * ALTO
    rng.linea = linea
    esc.poligono([(0, linea), (ANCHO, linea), (ANCHO, ALTO), (0, ALTO)], p["lejos"])
    colocar(lambda x: altura_de_colina(cabo, x))
    esc.poligono(puntos_de_colina(cabo)[:-2] + [(ANCHO, linea), (0, linea)], p["cerca"])
    # reflejo del sol en el agua: rayas de largo decreciente
    cx = rng.uniform(0.3, 0.7) * ANCHO
    for k in range(5):
        y = linea + 50 + 52 * k
        w = 56 - 9 * k
        esc.poligono([(cx - w, y), (cx + w, y), (cx + w, y + 4), (cx - w, y + 4)], p["sol"])


def _arq_bosque(esc, rng, p, colocar):
    lejos = colina_nueva(rng, 0.78, 26)
    esc.poligono(puntos_de_colina(lejos), p["lejos"])
    base = (0.94 + rng.nivel / 4) * ALTO
    # El motivo se apoya al pie del bosque: los árboles de delante tapan su base.
    colocar(lambda x: base - 60)
    x = -12.0
    puntos = [(0, ALTO)]
    while x < ANCHO + 12:
        h = rng.uniform(80, 190)
        a = rng.uniform(13, 24)
        puntos += [(x - a, base), (x, base - h), (x + a, base)]
        x += rng.uniform(22, 40)
    puntos.append((ANCHO, ALTO))
    esc.poligono(puntos, p["cerca"])


ARQUETIPOS = {
    "colinas": _arq_colinas,
    "montanas": _arq_montanas,
    "llanura": _arq_llanura,
    "marina": _arq_marina,
    "bosque": _arq_bosque,
}


NOMBRES_ARQUETIPOS = list(ARQUETIPOS)
