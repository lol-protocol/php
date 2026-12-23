"""Motivos de «Libros sagrados» (tipo de texto)."""
import math

from .trazos import H, TAU, W, colinas, estrella, hoja, _puntos_repartidos, rect_girado


def rayos_de_luz(r, c1, c2, fondo):
    """Rayos que salen de detrás de una colina, con halos alrededor del sol."""
    cx, cy = r.uniform(350, 1050), r.uniform(110, 140)
    n = r.randint(12, 18)
    giro = r.uniform(0, 1)
    figs = []
    for k in range(n):
        a = math.pi + (k + giro) * math.pi / n
        w = math.pi / n * 0.26
        figs.append(("poly", [(cx, cy), (cx + 2400 * math.cos(a - w), cy + 2400 * math.sin(a - w)),
                              (cx + 2400 * math.cos(a + w), cy + 2400 * math.sin(a + w))], c2))
    figs += [("ring", cx, cy, 64, c1, 1.6), ("ring", cx, cy, 46, c1, 2), ("circle", cx, cy, 30, c1)]
    figs.append(colinas(r, 168, 12, c1))
    return figs


def _mandala(cx, cy, rad, c1, c2, fondo, fase):
    s = rad * 1.02
    figs = [("ring", cx, cy, rad, c1, 3), ("ring", cx, cy, rad * 0.8, c2, 2)]
    for giro in (0, math.pi / 4):
        figs.append(rect_girado(cx, cy, s, s, fase + giro, c1))
    for giro in (0, math.pi / 4):
        figs.append(rect_girado(cx, cy, s * 0.62, s * 0.62, fase + giro, fondo))
    figs.append(estrella(cx, cy, rad * 0.4, c2, 8, 0.5))
    figs.append(("circle", cx, cy, rad * 0.1, c1))
    for k in range(10):
        a = TAU * k / 10 + fase
        figs.append(("circle", cx + rad * 0.9 * math.cos(a), cy + rad * 0.9 * math.sin(a), 2.6, c1))
    return figs


def mandala(r, c1, c2, fondo):
    """Mandalas de ocho puntas unidos por un hilo: geometría sin símbolos de ninguna religión."""
    n = r.randint(3, 5)
    centros, paso = _puntos_repartidos(r, n, 90)
    cy = 100
    figs = [("line", [(0, cy), (W, cy)], c2, 2)]
    for k in range(n + 1):
        x = k * (W / n)
        figs.append(rect_girado(x, cy, 12, 12, math.pi / 4, c2))
    for cx in centros:
        figs += _mandala(cx, cy, min(88, paso * 0.4) * r.uniform(0.85, 1.0), c1, c2, fondo, r.uniform(0, math.pi / 4))
    return figs


def rollos(r, c1, c2, fondo):
    """Hileras de rollos de pergamino con líneas de escritura."""
    n = r.randint(6, 8)
    slot = W / n
    cuerpos, rodillos, lineas = [], [], []
    for k in range(n):
        w = r.uniform(0.55, 0.76) * slot
        h = r.uniform(70, 130)
        cx = (k + 0.5) * slot + r.uniform(-0.08, 0.08) * slot
        x0, y = cx - w / 2, r.uniform(16, H - 16 - h)
        cuerpos.append(("rect", x0, y, w, h, c1))
        for xr in (x0, x0 + w):
            rodillos.append(("rect", xr - 7, y - 8, 14, h + 16, c2))
            rodillos.append(("circle", xr, y - 8, 7, c2))
            rodillos.append(("circle", xr, y + h + 8, 7, c2))
        for j in range(int((h - 14) // 13)):
            largo = (w - 36) * r.uniform(0.45, 1.0)
            lineas.append(("line", [(x0 + 18, y + 12 + j * 13), (x0 + 18 + largo, y + 12 + j * 13)], fondo, 3))
    return cuerpos + rodillos + lineas


def velas(r, c1, c2, fondo):
    """Velas encendidas de distintas alturas, con halo de luz."""
    cuerpos, llamas, halos = [], [], []
    x = r.uniform(10, 40)
    while x < W - 30:
        w, alto = r.uniform(12, 22), r.uniform(40, 115)
        cx, yl = x + w / 2, H - alto
        cuerpos.append(("rect", x, yl, w, alto + 1, c1))
        llamas.append(hoja(cx, yl - 4, r.uniform(22, 32), r.uniform(9, 13), -math.pi / 2, c2, 2))
        if r.random() < 0.55:
            halos.append(("ring", cx, yl - 19, r.uniform(20, 28), c2, 1.6))
        x += w + r.uniform(16, 50)
    mechas = [("line", [(g[1] + g[3] / 2, g[2] - 6), (g[1] + g[3] / 2, g[2])], c1, 2) for g in cuerpos]
    return cuerpos + mechas + llamas + halos


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "rayos_de_luz": ("Rayos de luz", rayos_de_luz),
    "mandala": ("Mandala", mandala),
    "rollos": ("Rollos", rollos),
    "velas": ("Velas", velas),
}
