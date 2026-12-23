"""Motivos de «Gótico» (movimiento literario)."""
import math

from .trazos import H, TAU, W, murcielago, ogiva


def arcos_ojivales(r, c1, c2, fondo):
    figs = [("rect", 0, 0, W, H, c1)]
    ancho, hueco = r.uniform(54, 72), r.uniform(26, 40)
    arranque = r.uniform(112, 128)
    x = r.uniform(10, 30)
    marcos, aberturas, partes, rosetas = [], [], [], []
    while x + ancho < W:
        marcos.append(("poly", ogiva(x - 5, ancho + 10, H + 1, arranque + 2), c2))
        aberturas.append(("poly", ogiva(x, ancho, H + 1, arranque), fondo))
        partes.append(("rect", x + ancho / 2 - 2, arranque - ancho * 0.5, 4, H - arranque + ancho * 0.5, c1))
        rosetas.append(("circle", x + ancho / 2, arranque - ancho * 0.62, ancho * 0.1, c1))
        x += ancho + hueco
    return figs + marcos + aberturas + partes + rosetas


def roseton(r, c1, c2, fondo):
    figs, lobulos, radios = [], [], []
    n = r.randint(2, 3)
    for k in range(n):
        cx, cy, R = (k + 0.5) * W / n + r.uniform(-50, 50), 100, r.uniform(72, 90)
        figs.append(("circle", cx, cy, R, c1))
        figs.append(("circle", cx, cy, R - 8, fondo))
        petalos = r.choice([8, 10, 12])
        for j in range(petalos):
            a = TAU * j / petalos
            lobulos.append(("circle", cx + 0.62 * R * math.cos(a), cy + 0.62 * R * math.sin(a), R * 0.2, c2))
            radios.append(("line", [(cx, cy), (cx + (R - 8) * math.cos(a), cy + (R - 8) * math.sin(a))], c1, 3))
        radios.append(("ring", cx, cy, R * 0.42, c1, 3))
        radios.append(("circle", cx, cy, R * 0.22, c1))
    return figs + lobulos + radios


def torres(r, c1, c2, fondo):
    figs = [("circle", r.uniform(200, 1200), r.uniform(45, 90), r.uniform(26, 40), c2)]
    for _ in range(3):
        figs.append(murcielago(r.uniform(60, W - 60), r.uniform(20, 90), r.uniform(8, 13), c1))
    cuerpos, tejados, huecos = [], [], []
    x = 0.0
    while x < W:
        ancho, alto = r.uniform(36, 60), r.uniform(70, 150)
        y = H - alto
        cuerpos.append(("rect", x, y, ancho, alto, c1))
        tejados.append(("poly", [(x - 4, y), (x + ancho / 2, y - r.uniform(35, 70)), (x + ancho + 4, y)], c1))
        huecos.append(("poly", ogiva(x + ancho / 2 - 5, 10, y + 36, y + 30, 3), fondo))
        x += ancho + r.uniform(10, 60)
    figs += cuerpos + tejados + huecos
    figs.append(("rect", 0, H - 42, W, 42, c1))
    for ax in range(0, W, 28):
        figs.append(("rect", ax, H - 54, 16, 12, c1))
    return figs


def cementerio(r, c1, c2, fondo):
    figs = [("circle", r.uniform(250, 1150), r.uniform(45, 85), r.uniform(28, 40), c2)]
    fase = r.uniform(0, TAU)
    figs.append(("poly", [(0, H)] + [(x, 168 + 8 * math.sin(x / 120 + fase)) for x in range(0, W + 1, 20)] + [(W, H)], c2))
    gruesas, finas = [], []

    def ramas(x, y, largo, ang, prof):
        if prof == 0:
            return
        x2, y2 = x + largo * math.cos(ang), y + largo * math.sin(ang)
        (gruesas if prof > 2 else finas).append(("line", [(x, y), (x2, y2)], c1, 4.5 if prof > 2 else 2))
        for da in (-r.uniform(0.3, 0.6), r.uniform(0.3, 0.6)):
            ramas(x2, y2, largo * r.uniform(0.66, 0.8), ang + da, prof - 1)

    ramas(r.uniform(80, 320), 176, 44, -math.pi / 2, 5)
    x = r.uniform(380, 520)
    while x < W - 40:
        if r.random() < 0.75:
            h = r.uniform(34, 58)
            figs.append(("rect", x - 11, 176 - h, 22, h, c1))
            figs.append(("circle", x, 176 - h, 11, c1))
        else:
            h = r.uniform(44, 66)
            figs.append(("rect", x - 3, 176 - h, 6, h, c1))
            figs.append(("rect", x - 12, 176 - h * 0.78, 24, 6, c1))
        x += r.uniform(55, 110)
    return figs + gruesas + finas


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "arcos_ojivales": ("Arcos ojivales", arcos_ojivales),
    "roseton": ("Rosetón", roseton),
    "torres": ("Torres", torres),
    "cementerio": ("Cementerio", cementerio),
}
