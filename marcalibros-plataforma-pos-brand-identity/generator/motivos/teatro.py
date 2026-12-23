"""Motivos de «Teatro» (tipo de texto)."""
import math

from .trazos import W, _colocar, elipse, _puntos_repartidos


def cortinas(r, c1, c2, fondo):
    """Telón abierto: cortinas con pliegues recogidas a los lados, cenefa arriba y un foco en el escenario."""
    ancho = r.uniform(360, 480)
    recogido = r.uniform(20, 70)

    def borde(y):
        return ancho - recogido * math.sin(math.pi * y / 180) ** 1.2

    figs = [("circle", W / 2, 128, r.uniform(58, 78), c2), ("ring", W / 2, 128, r.uniform(92, 110), c2, 1.6),
            ("rect", 0, 178, W, 22, c1)]
    for lado in (1, -1):
        def x_(v):
            return v if lado == 1 else W - v
        pts = [(x_(0), 0), (x_(ancho), 0)] + [(x_(borde(y)), y) for y in range(10, 181, 15)] + [(x_(borde(180)), 180), (x_(0), 180)]
        figs.append(("poly", pts, c1))
    for lado in (1, -1):
        for k in range(1, 9):
            x = k * (ancho - recogido) / 9
            figs.append(("line", [(x if lado == 1 else W - x, 30), (x if lado == 1 else W - x, 174)], fondo, 2.4))
    n = r.randint(6, 8)
    ancho_g = W / n
    figs.append(("rect", 0, 0, W, 22, c1))
    for k in range(n):
        figs.append(("poly", [(k * ancho_g + ancho_g / 2 + ancho_g / 2 * math.cos(t), 22 + 27 * math.sin(t))
                              for t in [math.pi * j / 8 for j in range(9)]], c1))
        figs.append(("circle", (k + 1) * ancho_g, 26, 5, c2))
    return figs


def _mascara(cx, cy, s, ang, comedia, c1, fondo):
    figs = [elipse(cx, cy, s * 0.8, s, ang, c1, 12)]
    signo = -1 if comedia else 1
    for lado in (-1, 1):
        ex, ey = _colocar([(lado * s * 0.34, -s * 0.18)], cx, cy, ang)[0]
        figs.append(elipse(ex, ey, s * 0.2, s * 0.085, ang + signo * lado * 0.4, fondo, 6))
        bx, by = _colocar([(lado * s * 0.34, -s * 0.46)], cx, cy, ang)[0]
        figs.append(("line", _colocar([(-s * 0.2, signo * lado * 0.08 * s), (s * 0.2, -signo * lado * 0.08 * s)], bx, by, ang), fondo, 3))
    amplitud = s * 0.2
    boca = [(t * s * 0.38, s * 0.42 + (amplitud * (1 - t * t) if comedia else amplitud * t * t))
            for t in [-1 + 2 * j / 8 for j in range(9)]]
    figs.append(("line", _colocar(boca, cx, cy, ang), fondo, 3.4))
    return figs


def mascaras(r, c1, c2, fondo):
    """Máscaras de comedia y de tragedia, alternadas y ligeramente inclinadas."""
    n = r.randint(6, 8)
    centros, paso = _puntos_repartidos(r, n, 50)
    figs, cintas = [], []
    for k, cx in enumerate(centros):
        s = min(r.uniform(40, 56), paso * 0.4)
        cy = 100 + r.uniform(-14, 14)
        ang = r.uniform(-0.3, 0.3)
        cintas.append(("line", [(cx - s * 0.75, cy - s * 0.6), (cx - s * 1.25, cy - s * 0.2), (cx - s * 1.1, cy + s * 0.5)], c2, 2.2))
        figs += _mascara(cx, cy, s, ang, k % 2 == 0, c1, fondo)
    return cintas + figs


def focos(r, c1, c2, fondo):
    """Focos que bajan del techo y dejan charcos de luz en el escenario, a veces con una silueta."""
    n = r.randint(4, 6)
    xs, paso = _puntos_repartidos(r, n, 90)
    conos, charcos, siluetas, lamparas = [], [], [], []
    for x in xs:
        xt = x + r.uniform(-50, 50)
        mitad = r.uniform(34, 58)
        conos.append(("poly", [(xt - 6, 16), (xt + 6, 16), (x + mitad, 178), (x - mitad, 178)], c2))
        charcos.append(elipse(x, 180, mitad, 9, 0, c2, 14))
        lamparas.append(("poly", [(xt - 15, 0), (xt + 15, 0), (xt + 9, 20), (xt - 9, 20)], c1))
        if r.random() < 0.65:
            siluetas.append(("circle", x, 104, 10, c1))
            siluetas.append(("poly", [(x - 14, 180), (x - 14, 128), (x - 7, 118), (x + 7, 118), (x + 14, 128), (x + 14, 180)], c1))
    return conos + [("rect", 0, 176, W, 24, c1)] + charcos + siluetas + lamparas


def platea(r, c1, c2, fondo):
    """Filas de butacas vistas desde el escenario, con algunos espectadores."""
    asientos, cabezas = [], []
    cx = W / 2
    pasillos = [W * r.uniform(0.28, 0.36), W * r.uniform(0.64, 0.72)]
    for fila in range(4):
        y0 = 40 + fila * 42
        x = 14 + (17 if fila % 2 else 0)
        while x < W - 14:
            if all(abs(x - p) > 20 for p in pasillos):
                y = y0 - 0.00005 * (x - cx) ** 2
                asientos.append(("rect", x - 12, y, 24, 18, c1))
                if r.random() < 0.55:
                    cabezas.append(("circle", x, y - 7, 8, c2))
            x += 34
    return asientos + cabezas


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "cortinas": ("Cortinas", cortinas),
    "mascaras": ("Máscaras", mascaras),
    "focos": ("Focos", focos),
    "platea": ("Platea", platea),
}
