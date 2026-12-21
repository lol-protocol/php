"""Adornos de Barroco, Clasicismo y Simbolismo."""

from nucleo.escena import ALTO, ANCHO
from ..geometria import arco_grueso, borde_de_marco


def _adorno_barroco(esc, rng, p, franja, motivo):
    """Marco dorado con volutas en las esquinas, como una cartela."""
    borde_de_marco(esc, 7, 3, p["sol"], 0.85)
    borde_de_marco(esc, 14, 1, p["sol"], 0.6)
    for (cx, cy, a0, a1) in ((26, 26, 180, 450), (ANCHO - 26, 26, 270, 540), (26, ALTO - 26, 90, 360), (ANCHO - 26, ALTO - 26, 0, 270)):
        arco_grueso(esc, cx, cy, 14, 3, a0, a1, p["sol"])
        esc.circulo(cx, cy, 3, p["sol"])


def _adorno_clasicismo(esc, rng, p, franja, motivo):
    """Grecas (meandro simplificado) en dos bandas, arriba y abajo, y filetes."""
    for y in (24, ALTO - 48):
        esc.velo(10, y, ANCHO - 10, y + 3, p["figura"], 0.7, 0)
        esc.velo(10, y + 21, ANCHO - 10, y + 24, p["figura"], 0.7, 0)
        x = 14
        while x < ANCHO - 24:
            esc.poligono([(x, y + 19), (x, y + 5), (x + 14, y + 5), (x + 14, y + 14), (x + 7, y + 14), (x + 7, y + 10)], p["figura"])
            x += 22


def _adorno_simbolismo(esc, rng, p, franja, motivo):
    """Aureola de círculos translúcidos alrededor del sol y filamentos de bruma verticales."""
    if esc.sol:
        cx, cy, r = esc.sol
        for k, op in ((6.0, 0.07), (4.4, 0.09), (3.0, 0.12), (1.9, 0.16)):
            esc.velo(round(cx - r * k, 1), round(cy - r * k, 1), round(cx + r * k, 1), round(cy + r * k, 1), p["sol"], op, round(r * k, 1))
    y0, y1 = (franja[1] - 10, franja[3] + 10) if franja else (-1, -1)
    for _ in range(rng.randint(5, 8)):
        x, y, largo = rng.uniform(14, ANCHO - 14), rng.uniform(0.05, 0.85) * ALTO, rng.uniform(60, 160)
        if y0 - largo <= y <= y1:
            continue
        esc.velo(round(x, 1), round(y, 1), round(x + 2, 1), round(y + largo, 1), p["sol"], round(rng.uniform(0.12, 0.22), 2), 1)


ADORNOS = {
    "barroco": _adorno_barroco, "clasicismo": _adorno_clasicismo, "simbolismo": _adorno_simbolismo,
}
