"""Motivos de «Modernismo anglosajón» (movimiento literario)."""
import math

from .trazos import H, TAU, W, _cerrada, colinas, elipse, _puntos_repartidos


def faro(r, c1, c2, fondo):
    """Un faro sobre las rocas, con haces de luz que barren un mar de líneas."""
    figs = []
    x = r.uniform(180, W - 180)
    base, alto = 168, r.uniform(110, 130)
    for k in range(5):
        y0 = 150 + k * 10
        lam, fase = r.uniform(120, 200), r.uniform(0, TAU)
        figs.append(("line", [(t, y0 + 3 * math.sin(TAU * t / lam + fase)) for t in range(-10, W + 11, 24)], c2, 2))
    rocas = [(x - 90, H), (x - 70, base - 6), (x - 30, base - 14), (x + 30, base - 12), (x + 80, base - 2), (x + 100, H)]
    figs.append(("poly", rocas, c1))
    top = base - alto
    figs.append(("poly", [(x - 22, base - 10), (x + 22, base - 10), (x + 13, top + 18), (x - 13, top + 18)], c1))
    for k in range(1, 4):
        y = base - 10 - k * (alto - 28) / 4
        figs.append(("rect", x - 22 + k * 2.4, y - 5, 44 - k * 4.8, 7, fondo))
    figs.append(("rect", x - 15, top + 2, 30, 16, c2))
    figs.append(("poly", [(x - 18, top + 2), (x + 18, top + 2), (x, top - 14)], c1))
    lado = r.choice([-1, 1])
    for ang in (-0.18, 0.0, 0.16):
        largo = r.uniform(380, 620)
        a = ang if lado > 0 else math.pi - ang
        p1 = (x + 15 * lado, top + 6)
        figs.append(("poly", [p1, (x + 15 * lado + largo * math.cos(a), top + 6 + largo * math.sin(a) - 22),
                              (x + 15 * lado + largo * math.cos(a), top + 6 + largo * math.sin(a) + 22)], c2))
    for _ in range(r.randint(3, 6)):
        px, py = r.uniform(30, W - 30), r.uniform(18, 60)
        figs.append(("line", [(px - 8, py - 3), (px, py), (px + 8, py - 3)], c1, 2))
    return figs


def _reloj(cx, cy, rad, horas, minutos, c1, c2):
    figs = [("ring", cx, cy, rad, c1, 3)]
    for k in range(12):
        a = TAU * k / 12
        figs.append(("line", [(cx + 0.78 * rad * math.cos(a), cy + 0.78 * rad * math.sin(a)),
                              (cx + 0.9 * rad * math.cos(a), cy + 0.9 * rad * math.sin(a))], c2, 2))
    ah = TAU * (horas / 12) - math.pi / 2
    am = TAU * (minutos / 60) - math.pi / 2
    figs.append(("line", [(cx, cy), (cx + 0.5 * rad * math.cos(ah), cy + 0.5 * rad * math.sin(ah))], c1, 3.5))
    figs.append(("line", [(cx, cy), (cx + 0.78 * rad * math.cos(am), cy + 0.78 * rad * math.sin(am))], c1, 2.5))
    figs.append(("circle", cx, cy, 4, c1))
    return figs


def relojes(r, c1, c2, fondo):
    """Esferas de reloj que marcan horas distintas: el tiempo de un solo día, contado por varias voces."""
    figs = []
    n = r.randint(4, 6)
    xs, paso = _puntos_repartidos(r, n, 80)
    for cx in xs:
        rad = r.uniform(34, min(62, paso * 0.42))
        cy = r.uniform(70, 130)
        figs += _reloj(cx, cy, rad, r.uniform(0, 12), r.uniform(0, 60), c1, c2)
    for k in range(len(xs) - 1):
        figs.append(("line", [(xs[k] + 50, 100 + r.uniform(-30, 30)), (xs[k + 1] - 50, 100 + r.uniform(-30, 30))], c2, 1.5))
    return figs


def tierra_baldia(r, c1, c2, fondo):
    """Llanura seca con árboles sin hojas, piedras y una grieta que cruza el suelo."""
    figs = [colinas(r, 162, 6, c2, paso=40)]
    for _ in range(r.randint(3, 5)):
        x, base = r.uniform(60, W - 60), r.uniform(150, 160)
        alto = r.uniform(70, 120)
        figs.append(("line", [(x, base), (x + r.uniform(-6, 6), base - alto)], c1, 4))
        for _ in range(r.randint(3, 5)):
            y = base - alto * r.uniform(0.35, 0.9)
            lado = r.choice([-1, 1])
            largo = r.uniform(18, 40)
            figs.append(("line", [(x, y), (x + lado * largo, y - largo * r.uniform(0.4, 0.9))], c1, 2.2))
    grieta = [(r.uniform(0, 200), 182)]
    while grieta[-1][0] < W:
        grieta.append((grieta[-1][0] + r.uniform(40, 90), 176 + r.uniform(-6, 12)))
    figs.append(("line", grieta, c1, 2))
    for _ in range(r.randint(6, 10)):
        figs.append(elipse(r.uniform(20, W - 20), r.uniform(164, 190), r.uniform(6, 14), r.uniform(4, 7), r.uniform(-0.3, 0.3), c1, n=8))
    return figs


def fragmentos(r, c1, c2, fondo):
    """Esquirlas de vidrio que se separan: una imagen rota en piezas, como un poema hecho de citas."""
    figs = []
    x = 0.0
    while x < W:
        ancho = r.uniform(50, 120)
        pts = [(x + r.uniform(-8, 8), r.uniform(10, 40)), (x + ancho + r.uniform(-8, 8), r.uniform(10, 40)),
               (x + ancho + r.uniform(-14, 14), r.uniform(150, 190)), (x + r.uniform(-14, 14), r.uniform(150, 190))]
        cx = sum(p[0] for p in pts) / 4
        cy = sum(p[1] for p in pts) / 4
        esc = r.uniform(0.55, 0.85)
        dy = r.uniform(-12, 12)
        pts = [(cx + (px - cx) * esc, cy + (py - cy) * esc + dy) for px, py in pts]
        if r.random() < 0.5:
            figs.append(("poly", pts, r.choice([c1, c2])))
        else:
            figs.append(("line", _cerrada(pts), c1, 2.4))
        x += ancho + r.uniform(4, 16)
    return figs


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "faro": ("Faro", faro),
    "relojes": ("Relojes", relojes),
    "tierra_baldia": ("Tierra baldía", tierra_baldia),
    "fragmentos": ("Fragmentos", fragmentos),
}
