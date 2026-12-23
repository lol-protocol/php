"""Motivos de «Viajes y crónicas» (tipo de texto)."""
import math

from .trazos import H, TAU, W, _cerrada, _puntos_repartidos


def _rosa(cx, cy, rad, ang, c1, c2, fondo):
    figs = [("ring", cx, cy, rad * 0.72, c1, 2), ("ring", cx, cy, rad * 0.8, c2, 1.5)]
    for k in range(12):
        a = ang + TAU * k / 12
        figs.append(("line", [(cx + rad * 0.85 * math.cos(a), cy + rad * 0.85 * math.sin(a)),
                              (cx + rad * 0.92 * math.cos(a), cy + rad * 0.92 * math.sin(a))], c1, 1.6))
    for largo, giro in ((0.64, math.pi / 4), (1.0, 0.0)):
        for k in range(4):
            a = ang + giro + k * math.pi / 2
            punta = (cx + rad * largo * math.cos(a), cy + rad * largo * math.sin(a))
            izq = (cx + rad * 0.2 * math.cos(a - math.pi / 4), cy + rad * 0.2 * math.sin(a - math.pi / 4))
            der = (cx + rad * 0.2 * math.cos(a + math.pi / 4), cy + rad * 0.2 * math.sin(a + math.pi / 4))
            figs.append(("poly", [(cx, cy), punta, izq], c1 if largo == 1.0 else c2))
            figs.append(("poly", [(cx, cy), punta, der], c2 if largo == 1.0 else c1))
    figs.append(("circle", cx, cy, rad * 0.07, fondo))
    return figs


def brujula(r, c1, c2, fondo):
    """Rosas de los vientos con rumbos que cruzan el mapa, como en las cartas de navegación antiguas."""
    n = r.randint(3, 4)
    centros, paso = _puntos_repartidos(r, n, 100)
    figs, rosas = [], []
    for cx in centros:
        rad = min(r.uniform(62, 86), paso * 0.4)
        ang0 = r.uniform(0, math.pi / 8)
        for k in range(5):
            a = ang0 + k * math.pi / 5 + math.pi / 10
            figs.append(("line", [(cx - 800 * math.cos(a), 100 - 800 * math.sin(a)),
                                  (cx + 800 * math.cos(a), 100 + 800 * math.sin(a))], c2, 1))
        rosas.append((cx, rad, ang0))
    for cx, rad, ang0 in rosas:
        figs.append(("circle", cx, 100, rad * 0.9, fondo))
        figs += _rosa(cx, 100, rad, ang0 - math.pi / 2, c1, c2, fondo)
    return figs


def mapa_y_ruta(r, c1, c2, fondo):
    """Curvas de nivel de un terreno, con una ruta punteada que va de un círculo a una cruz."""
    figs = []
    n = r.randint(3, 4)
    centros, paso = _puntos_repartidos(r, n, 120)
    for cx in centros:
        cy = r.uniform(60, 140)
        f1, f2 = r.uniform(0, TAU), r.uniform(0, TAU)
        rmax = min(80, paso * 0.2)
        for k in range(4):
            rad = rmax * (k + 1) / 4
            pts = []
            for j in range(20):
                t = TAU * j / 20
                m = rad * (1 + 0.16 * math.sin(3 * t + f1) + 0.09 * math.sin(5 * t + f2))
                pts.append((cx + m * 1.9 * math.cos(t), cy + m * 0.95 * math.sin(t)))
            figs.append(("line", _cerrada(pts), c2, 1.6))
    fase, lam = r.uniform(0, TAU), r.uniform(300, 420)
    muestras = [(x, 100 + 52 * math.sin(TAU * x / lam + fase) + 14 * math.sin(TAU * x / (lam * 0.37))) for x in range(40, W - 39, 6)]
    ruta = [("line", muestras[i:i + 4], c1, 3.2) for i in range(0, len(muestras) - 4, 7)]
    x0, y0 = muestras[0]
    x1, y1 = muestras[-1]
    marcas = [("ring", x0, y0, 8, c1, 3),
              ("line", [(x1 - 9, y1 - 9), (x1 + 9, y1 + 9)], c1, 4.5), ("line", [(x1 - 9, y1 + 9), (x1 + 9, y1 - 9)], c1, 4.5)]
    return figs + ruta + marcas


def _velero(cx, base, s, c1, c2):
    return [("poly", [(cx - 0.55 * s, base - 0.18 * s), (cx + 0.6 * s, base - 0.18 * s), (cx + 0.4 * s, base), (cx - 0.4 * s, base)], c1),
            ("line", [(cx, base - 0.18 * s), (cx, base - 1.25 * s)], c1, 2.2),
            ("poly", [(cx + 3, base - 1.15 * s), (cx + 3, base - 0.28 * s), (cx + 0.52 * s, base - 0.28 * s)], c2),
            ("poly", [(cx - 3, base - 1.0 * s), (cx - 3, base - 0.28 * s), (cx - 0.5 * s, base - 0.28 * s)], c1),
            ("poly", [(cx, base - 1.25 * s), (cx + 0.2 * s, base - 1.19 * s), (cx, base - 1.13 * s)], c1)]


def veleros(r, c1, c2, fondo):
    """Veleros de distinto tamaño sobre un mar de olas, con aves en el cielo."""
    figs = []
    for k in range(4):
        figs.append(("line", onda_mar(r, 128 + k * 20, k), c2, 2.2))
    n = r.randint(4, 6)
    xs, paso = _puntos_repartidos(r, n, 70)
    barcos = []
    for cx in xs:
        s = r.uniform(34, 70)
        barcos += _velero(cx, 118 + (s - 34) * 1.1, s, c1, c2)
    pajaros = []
    for _ in range(r.randint(4, 7)):
        x, y = r.uniform(30, W - 30), r.uniform(14, 50)
        pajaros.append(("line", [(x - 9, y - 4), (x, y), (x + 9, y - 4)], c1, 2.2))
    return figs + barcos + pajaros


def onda_mar(r, y0, k):
    lam, fase = r.uniform(110, 190), r.uniform(0, TAU)
    return [(x, y0 + 4 * math.sin(TAU * x / lam + fase)) for x in range(-10, W + 11, 18)]


def cordillera(r, c1, c2, fondo):
    """Dos cadenas de montañas (la lejana solo de contorno), caras iluminadas y una bandera en la cumbre más alta."""
    def cadena(base, hmin, hmax, wmin, wmax):
        pts, picos, x = [], [], -r.uniform(20, 80)
        valle_ant = (x, base - r.uniform(0, 12))
        while x < W + 60:
            w, h = r.uniform(wmin, wmax), r.uniform(hmin, hmax)
            valle_sig = (x + w, base - r.uniform(0, 12))
            pico = (x + w * r.uniform(0.38, 0.62), base - h)
            pts += [valle_ant, pico]
            picos.append((pico, valle_ant, valle_sig))
            valle_ant, x = valle_sig, x + w
        pts.append(valle_ant)
        return pts, picos

    atras, _ = cadena(150, 45, 95, 130, 230)
    frente, picos = cadena(192, 80, 140, 150, 270)
    figs = [("line", atras, c2, 2.4), ("poly", [(-60, H + 2)] + frente + [(W + 60, H + 2)], c1)]
    for (px, py), (xl, yl), (xr, yr) in picos:
        if px < -40 or px > W + 40:
            continue
        figs.append(("poly", [(px, py), (xr, yr), (px + (xr - px) * 0.18, max(yl, yr) + 4), (px, py + (max(yl, yr) - py) * 0.62)], c2))
    visibles = [p for p in picos if 80 < p[0][0] < W - 80]
    if visibles:
        px, py = min(visibles, key=lambda p: p[0][1])[0]
        figs.append(("line", [(px, py), (px, py - 36)], c2, 2.4))
        figs.append(("poly", [(px, py - 36), (px + 24, py - 29), (px, py - 22)], c2))
    return figs


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "brujula": ("Brújula", brujula),
    "mapa_y_ruta": ("Mapa y ruta", mapa_y_ruta),
    "veleros": ("Veleros", veleros),
    "cordillera": ("Cordillera", cordillera),
}
