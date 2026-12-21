"""Adornos de Realismo, Naturalismo, Modernismo y Vanguardias."""
import math

from nucleo.escena import ALTO, ANCHO
from ..geometria import borde_de_marco


def _adorno_realismo(esc, rng, p, franja, motivo):
    """Doble filete fino, como el marco de un grabado de libro."""
    borde_de_marco(esc, 6, 2, p["sol"], 0.6)
    borde_de_marco(esc, 11, 1, p["sol"], 0.45)


def _adorno_naturalismo(esc, rng, p, franja, motivo):
    """Estratos de tierra al pie de la pieza: el medio que determina a los personajes."""
    from_y = ALTO - 96
    for k in range(4):
        y0 = from_y + k * 24
        ondas = [(x, round(y0 + 5 * math.sin(x / 26 + k * 1.7 + rng.uniform(0, 1)), 1)) for x in range(0, ANCHO + 1, 20)]
        esc.poligono(ondas + [(ANCHO, ALTO), (0, ALTO)], p["cerca"] if k % 2 == 0 else p["lejos"])
    for _ in range(14):
        esc.circulo(round(rng.uniform(6, ANCHO - 6), 1), round(rng.uniform(from_y + 20, ALTO - 6), 1), round(rng.uniform(1.4, 3.2), 1), p["figura"])


def _adorno_modernismo(esc, rng, p, franja, motivo):
    """Sarmientos de línea de látigo (art nouveau) por los bordes, con hojas."""
    for lado, x0 in ((-1, 8), (1, ANCHO - 8)):
        fase = rng.uniform(0, math.pi)
        y, izq, der = 40.0, [], []
        while y < 0.62 * ALTO:
            x = x0 + lado * 0 + 5 * math.sin(y / 38 + fase)
            g = 1.6 + 1.2 * math.sin(y / 70 + 1)
            izq.append((round(x - g, 1), round(y, 1)))
            der.append((round(x + g, 1), round(y, 1)))
            y += 12
        esc.poligono(izq + der[::-1], p["sol"])
        for k in range(1, len(izq), 3):
            xh, yh = izq[k]
            esc.circulo(round(xh - lado * 6, 1), yh, 3.4, p["sol"])


def _adorno_vanguardias(esc, rng, p, franja, motivo):
    """Formas geométricas planas superpuestas, como un collage, fuera de la franja de texto."""
    y0, y1 = (franja[1] - 14, franja[3] + 14) if franja else (-1, -1)
    colores = [p["sol"], p["cerca"], p["lejos"], p["figura"]]
    for _ in range(rng.randint(5, 8)):
        cx, cy = rng.uniform(10, ANCHO - 10), rng.uniform(40, ALTO - 60)
        s = rng.uniform(10, 28)
        if y0 - s <= cy <= y1 + s:
            continue
        c = rng.choice(colores)
        forma = rng.choice(("circulo", "triangulo", "barra", "diagonal"))
        if forma == "circulo":
            esc.circulo(round(cx, 1), round(cy, 1), round(s, 1), c)
        elif forma == "triangulo":
            esc.poligono([(round(cx - s, 1), round(cy + s, 1)), (round(cx + s, 1), round(cy + s, 1)), (round(cx, 1), round(cy - s, 1))], c)
        elif forma == "barra":
            esc.poligono([(0, round(cy, 1)), (ANCHO, round(cy, 1)), (ANCHO, round(cy + s / 3, 1)), (0, round(cy + s / 3, 1))], c)
        else:
            esc.poligono([(round(cx - s * 2, 1), round(cy + s, 1)), (round(cx - s * 2 + 6, 1), round(cy + s, 1)),
                          (round(cx + s * 2, 1), round(cy - s, 1)), (round(cx + s * 2 - 6, 1), round(cy - s, 1))], c)


ADORNOS = {
    "realismo": _adorno_realismo, "naturalismo": _adorno_naturalismo, "modernismo": _adorno_modernismo,
    "vanguardias": _adorno_vanguardias,
}
