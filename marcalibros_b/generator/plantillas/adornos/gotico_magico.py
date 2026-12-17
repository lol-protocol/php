"""Adornos del Gótico y del Realismo mágico."""
import math

from nucleo.escena import ALTO, ANCHO
from ..motivos.realismo_magico_a import _mariposa, color_oro


def _adorno_gotico(esc, rng, p, franja, motivo):
    """Niebla en bandas bajas y arco ojival que enmarca la parte alta, como una ventana."""
    y = rng.uniform(0.64, 0.7) * ALTO
    while y < 0.92 * ALTO:
        alto = rng.uniform(22, 44)
        esc.velo(0, round(y, 1), ANCHO, round(y + alto, 1), p["sol"], round(rng.uniform(0.10, 0.2), 2), 0)
        y += alto + rng.uniform(40, 90)
    # Arco ojival equilátero: dos arcos de radio igual al ancho, con centros en los arranques
    # opuestos; la clave queda a 173 px sobre el arranque. Se rellenan las enjutas.
    r, arranque, n = ANCHO, 220, 14
    izq = [(round(r - r * math.cos(math.radians(60 * k / n)), 1), round(arranque - r * math.sin(math.radians(60 * k / n)), 1))
           for k in range(n + 1)]  # del arranque izquierdo a la clave
    der = [(round(ANCHO - x, 1), y) for x, y in izq]  # del arranque derecho a la clave
    esc.poligono([(0, 0), (ANCHO, 0), (ANCHO, arranque)] + der + list(reversed(izq)), p["cerca"])


def _adorno_magico(esc, rng, p, franja, motivo):
    """Mariposas amarillas que acompañan a la pieza, fuera de la franja de texto."""
    if motivo in ("mariposas", "petalos"):
        return
    oro = color_oro(p)
    y0, y1 = (franja[1] - 24, franja[3] + 24) if franja else (-1, -1)
    for _ in range(rng.randint(4, 6)):
        y = rng.uniform(0.04, 0.9) * ALTO
        x = rng.uniform(0.12, 0.88) * ANCHO
        if y0 <= y <= y1:
            continue
        _mariposa(esc, x, y, rng.uniform(8, 13), oro)


ADORNOS = {
    "gotico": _adorno_gotico, "realismo-magico": _adorno_magico,
}
