"""Motivos de «Leyes y reglamentos» (tipo de texto)."""
import math

from .trazos import H, TAU, W, _arco, _colocar, estrella, _puntos_repartidos, _rect_pts


def _balanza(cx, s, incl, c1, c2):
    figs = []
    ycentro = 42
    largo = 92 * s
    ex, ey = largo * math.cos(incl), largo * math.sin(incl)
    figs.append(("line", [(cx, ycentro), (cx, 180)], c1, 5))
    figs.append(("poly", [(cx - 44 * s, 192), (cx + 44 * s, 192), (cx + 24 * s, 176), (cx - 24 * s, 176)], c1))
    figs.append(("line", [(cx - ex, ycentro - ey), (cx + ex, ycentro + ey)], c1, 5))
    figs.append(("circle", cx, ycentro - 7 * s, 7 * s, c1))
    for lado, (bx, by) in ((-1, (cx - ex, ycentro - ey)), (1, (cx + ex, ycentro + ey))):
        py = by + 64 * s
        figs.append(("line", [(bx - 34 * s, py), (bx, by), (bx + 34 * s, py)], c2, 1.8))
        figs.append(("poly", _arco(bx, py, 36 * s, 0, math.pi, 8), c1))
        figs.append(("circle", bx, by, 4.5 * s, c1))
    return figs


def balanza(r, c1, c2, fondo):
    """Balanzas de la justicia, cada una con una inclinación distinta."""
    n = r.choice([3, 3, 4])
    centros, _ = _puntos_repartidos(r, n, 150)
    figs = []
    for cx in centros:
        figs += _balanza(cx, r.uniform(0.82, 0.98), r.uniform(-0.2, 0.2), c1, c2)
    return figs


def sellos(r, c1, c2, fondo):
    """Sellos oficiales de borde dentado con su cinta, sin ningún emblema real."""
    n = r.randint(6, 8)
    centros, paso = _puntos_repartidos(r, n, 50)
    cintas, cuerpos, detalles = [], [], []
    for cx in centros:
        rad = min(r.uniform(34, 46), paso * 0.42)
        cy = r.uniform(78, 98)
        for lado in (-1, 1):
            cintas.append(("poly", [(cx + lado * rad * 0.15, cy + rad * 0.6), (cx + lado * rad * 0.75, cy + rad * 0.75),
                                    (cx + lado * rad * 0.95, cy + rad * 1.75), (cx + lado * rad * 0.5, cy + rad * 1.45),
                                    (cx + lado * rad * 0.1, cy + rad * 1.75)], c2))
        pts = [(cx + rad * (1 if k % 2 else 0.92) * math.cos(TAU * k / 22), cy + rad * (1 if k % 2 else 0.92) * math.sin(TAU * k / 22))
               for k in range(22)]
        cuerpos.append(("poly", pts, c1))
        detalles.append(("ring", cx, cy, rad * 0.7, fondo, 2.4))
        detalles.append(estrella(cx, cy, rad * 0.46, fondo, 5, 0.45))
    return cintas + cuerpos + detalles


def articulos(r, c1, c2, fondo):
    """Columnas de artículos numerados: encabezado, viñetas y párrafos."""
    n = r.randint(7, 9)
    ancho = W / n
    figs, lineas, separadores = [], [], []
    for k in range(n):
        x0, w = k * ancho + 16, ancho - 32
        figs.append(("rect", x0, 16, w * r.uniform(0.35, 0.6), 9, c1))
        y = 42
        while y < H - 22:
            figs.append(("circle", x0 + 4, y + 1, 3.6, c1))
            for _ in range(r.randint(1, 3)):
                if y > H - 16:
                    break
                lineas.append(("line", [(x0 + 16, y), (x0 + 16 + (w - 16) * r.uniform(0.55, 1.0), y)], c2, 3))
                y += 12
            y += 8
        if k:
            separadores.append(("line", [(k * ancho, 10), (k * ancho, H - 10)], c2, 1.4))
    return figs + lineas + separadores


def mazo(r, c1, c2, fondo):
    """Mazos de juez a punto de golpear su base; arcos de sonido marcan el golpe."""
    n = r.randint(4, 6)
    centros, paso = _puntos_repartidos(r, n, 90)
    bases, mazos, sonido = [], [], []
    for cx in centros:
        s = r.uniform(1.0, 1.25)
        bases.append(("rect", cx - 34 * s, 166, 68 * s, 14, c1))
        bases.append(("rect", cx - 46 * s, 180, 92 * s, 10, c2))
        ang = r.choice([-1, 1]) * r.uniform(0.55, 1.1)
        hx, hy = cx + r.uniform(-8, 8), 62 + r.uniform(-4, 8)

        def loc(pts):
            return _colocar([(x * s, y * s) for x, y in pts], hx, hy, ang)
        mazos.append(("poly", loc(_rect_pts(-27, -15, 54, 30)), c1))
        mazos.append(("poly", loc(_rect_pts(-34, -18, 8, 36)), c2))
        mazos.append(("poly", loc(_rect_pts(26, -18, 8, 36)), c2))
        mazos.append(("poly", loc(_rect_pts(-4.5, 15, 9, 70)), c1))
        gx, gy = loc([(0, 88)])[0]
        mazos.append(("circle", gx, gy, 8 * s, c2))
        for k, rad in enumerate((16, 27)):
            sonido.append(("line", _arco(cx, 164, rad * s, math.pi * 1.12, math.pi * 1.88, 6), c2, 2.2 - 0.4 * k))
    return bases + mazos + sonido


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "balanza": ("Balanza", balanza),
    "sellos": ("Sellos", sellos),
    "articulos": ("Artículos", articulos),
    "mazo": ("Mazo", mazo),
}
