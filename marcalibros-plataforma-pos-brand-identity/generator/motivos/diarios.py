"""Motivos de «Diarios y memorias» (tipo de texto)."""
import math

from .trazos import H, TAU, W, _cerrada, estrella, flor, hoja, _puntos_repartidos, _rect_pts


def calendario(r, c1, c2, fondo):
    """Cuadrícula de días con algunos marcados: círculos, cruces y puntos."""
    celda = 40
    figs = []
    for x in range(0, W + 1, celda):
        figs.append(("line", [(x, 0), (x, H)], c2, 1.5))
    for y in range(0, H + 1, celda):
        figs.append(("line", [(0, y), (W, y)], c2, 1.5))
    llenos, anillos, cruces, puntos = [], [], [], []
    for i in range(W // celda):
        for j in range(H // celda):
            cx, cy = i * celda + celda / 2, j * celda + celda / 2
            v = r.random()
            if v < 0.2:
                llenos.append(("circle", cx, cy, 11, c1))
            elif v < 0.3:
                anillos.append(("ring", cx, cy, 13, c1, 2.5))
            elif v < 0.4:
                cruces.append(("line", [(cx - 8, cy - 8), (cx + 8, cy + 8)], c1, 3))
                cruces.append(("line", [(cx - 8, cy + 8), (cx + 8, cy - 8)], c1, 3))
            elif v < 0.55:
                puntos.append(("circle", cx, cy, 2.8, c2))
    return figs + llenos + anillos + cruces + puntos


def _luna_fase(cx, cy, rad, fase, c1):
    """Luna en la fase `fase` (0 nueva, 0.5 llena, 1 nueva otra vez)."""
    creciente = fase <= 0.5
    p = fase if creciente else 1 - fase
    k = math.cos(TAU * p)
    signo = 1 if creciente else -1
    borde = [(signo * rad * math.sin(t), -rad * math.cos(t)) for t in [math.pi * j / 10 for j in range(11)]]
    terminador = [(signo * k * rad * math.sin(t), -rad * math.cos(t)) for t in [math.pi - math.pi * j / 10 for j in range(11)]]
    pts = [(cx + x, cy + y) for x, y in borde + terminador]
    return [("ring", cx, cy, rad, c1, 2.2), ("poly", pts, c1)]


def fases_lunares(r, c1, c2, fondo):
    """Ciclo de fases de la luna, de izquierda a derecha, con estrellas pequeñas."""
    n = r.randint(9, 12)
    centros, paso = _puntos_repartidos(r, n, 50)
    rad = min(34, paso * 0.36)
    desfase = r.uniform(0, 1)
    figs, estrellas = [], []
    for k, cx in enumerate(centros):
        cy = 100 + 22 * math.sin(k * 0.9 + desfase * TAU)
        figs += _luna_fase(cx, cy, rad, (k / n + desfase) % 1, c1)
    for _ in range(r.randint(14, 20)):
        estrellas.append(estrella(r.uniform(10, W - 10), r.uniform(12, H - 12), r.uniform(3, 6), c2, 4, 0.3))
    return estrellas + figs


def ventana_lluvia(r, c1, c2, fondo):
    """Ventanas con marcos de madera y gotas de lluvia resbalando por el vidrio."""
    n = r.randint(3, 4)
    centros, paso = _puntos_repartidos(r, n, 20)
    marcos, travesanos, lluvia = [], [], []
    for cx in centros:
        w, h = min(r.uniform(150, 220), paso * 0.8), r.uniform(150, 176)
        x0, y0 = cx - w / 2, (H - h) / 2
        marcos.append(("line", _cerrada(_rect_pts(x0, y0, w, h)), c1, 6))
        travesanos.append(("line", [(cx, y0), (cx, y0 + h)], c1, 3.5))
        for f in (1 / 3, 2 / 3) if h > 160 else (0.5,):
            travesanos.append(("line", [(x0, y0 + h * f), (x0 + w, y0 + h * f)], c1, 3.5))
        for _ in range(r.randint(4, 6)):
            gx = r.uniform(x0 + 8, x0 + w - 8)
            gy = r.uniform(y0 + 12, y0 + h * 0.6)
            lluvia.append(("line", [(gx, gy), (gx + r.uniform(-3, 3), gy + r.uniform(18, 40))], c2, 2))
            lluvia.append(("circle", gx, gy, 3.4, c2))
    for _ in range(r.randint(50, 70)):
        x, y = r.uniform(0, W), r.uniform(0, H - 10)
        lluvia.append(("line", [(x, y), (x - 4, y + 13)], c2, 1.8))
    return marcos + travesanos + lluvia


def herbario(r, c1, c2, fondo):
    """Plantas prensadas, cada una con su etiqueta, como en un cuaderno de campo."""
    n = r.randint(4, 6)
    centros, paso = _puntos_repartidos(r, n, 50)
    tallos, hojas, flores, etiquetas = [], [], [], []
    for cx in centros:
        base = (cx + r.uniform(-14, 14), H - 34)
        alto = r.uniform(110, 150)
        ang = -math.pi / 2 + r.uniform(-0.18, 0.18)
        punta = (base[0] + alto * math.cos(ang), base[1] + alto * math.sin(ang))
        tallos.append(("line", [base, punta], c1, 2.5))
        for j in range(1, r.randint(5, 7)):
            t = j / 8 + 0.05
            px, py = base[0] + (punta[0] - base[0]) * t, base[1] + (punta[1] - base[1]) * t
            largo = 38 * (1 - 0.55 * t) + 8
            hojas.append(hoja(px, py, largo, largo * 0.4, ang - 0.9, c1, 2))
            hojas.append(hoja(px, py, largo, largo * 0.4, ang + 0.9, c2, 2))
        petalos, centro = flor(punta[0], punta[1] - 4, r.uniform(9, 13), 5, c2, c1, r.uniform(0, TAU))
        flores += petalos + [centro]
        etiquetas.append(("rect", cx - 18, H - 24, 36, 16, c2))
        etiquetas.append(("line", [(cx - 11, H - 16), (cx + 11, H - 16)], fondo, 2))
    return tallos + hojas + flores + etiquetas


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "calendario": ("Calendario", calendario),
    "fases_lunares": ("Fases lunares", fases_lunares),
    "ventana_lluvia": ("Ventana con lluvia", ventana_lluvia),
    "herbario": ("Herbario", herbario),
}
