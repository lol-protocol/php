"""Ayudas geométricas comunes: el suelo bajo un motivo, las colinas y los marcos."""
import math

from nucleo.escena import ALTO, ANCHO


def suelo_bajo(altura, x):
    return altura(x) + 3


def x_al_azar(rng, a=0.3, b=0.7):
    return rng.uniform(a, b) * ANCHO


def colina_nueva(rng, base, amp):
    return {
        "base": (base + rng.nivel) * ALTO,
        "amp": amp,
        "fase": rng.uniform(0, 2 * math.pi),
        "frec": rng.uniform(0.8, 1.6),
    }


def altura_de_colina(c, x):
    t = 2 * math.pi * x / ANCHO
    return (c["base"]
            + c["amp"] * math.sin(c["frec"] * t + c["fase"])
            + 0.4 * c["amp"] * math.sin(2.3 * c["frec"] * t))


def puntos_de_colina(c):
    puntos = [(x, round(altura_de_colina(c, x), 1)) for x in range(0, ANCHO + 1, 5)]
    return puntos + [(ANCHO, ALTO), (0, ALTO)]


def borde_de_marco(esc, inset, grosor, color, opacidad):
    for (x0, y0, x1, y1) in ((inset, inset, ANCHO - inset, inset + grosor),
                             (inset, ALTO - inset - grosor, ANCHO - inset, ALTO - inset),
                             (inset, inset, inset + grosor, ALTO - inset),
                             (ANCHO - inset - grosor, inset, ANCHO - inset, ALTO - inset)):
        esc.velo(x0, y0, x1, y1, color, opacidad, 0)


def arco_grueso(esc, cx, cy, r, w, a0, a1, color, n=14):
    ext = [(round(cx + r * math.cos(math.radians(a0 + (a1 - a0) * k / n)), 1), round(cy + r * math.sin(math.radians(a0 + (a1 - a0) * k / n)), 1)) for k in range(n + 1)]
    inte = [(round(cx + (r - w) * math.cos(math.radians(a0 + (a1 - a0) * k / n)), 1), round(cy + (r - w) * math.sin(math.radians(a0 + (a1 - a0) * k / n)), 1)) for k in range(n, -1, -1)]
    esc.poligono(ext + inte, color)


def redondear_puntos(pts):
    return [(round(x, 1), round(y, 1)) for x, y in pts]
