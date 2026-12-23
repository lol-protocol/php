"""Motivos de «Discursos» (tipo de texto)."""
import math

from .trazos import TAU, W, _arco, _colocar, elipse, estrella, _puntos_repartidos


def atril(r, c1, c2, fondo):
    """Un atril con micrófono frente a filas de cabezas que escuchan."""
    figs = []
    x = r.uniform(200, W - 200)
    figs.append(("poly", [(x - 60, 70), (x + 60, 70), (x + 44, 186), (x - 44, 186)], c1))
    figs.append(("rect", x - 72, 62, 144, 12, c1))
    figs.append(("line", [(x + 20, 62), (x + 28, 30)], c1, 3))
    figs.append(elipse(x + 30, 24, 7, 10, 0.3, c1, n=10))
    figs.append(estrella(x, 120, 18, fondo, puntas=r.choice([5, 8]), k=0.45))
    cabezas, hombros = [], []
    for k in range(2):
        y = 156 + k * 22
        cx = r.uniform(0, 40)
        while cx < W:
            if abs(cx - x) > 90:
                cabezas.append(("circle", cx, y, 11, c2))
                hombros.append(("rect", cx - 18, y + 14, 36, 30, c2))
            cx += r.uniform(36, 50)
    return figs + cabezas + hombros


def ondas_de_voz(r, c1, c2, fondo):
    """La forma de onda de una voz: barras verticales que suben y bajan con el ritmo de las frases."""
    figs = []
    x = 20.0
    fase = r.uniform(0, TAU)
    while x < W - 20:
        frase = r.uniform(120, 260)
        fin = min(x + frase, W - 20)
        while x < fin:
            env = math.sin(math.pi * (x - (fin - frase)) / frase)
            alto = max(4, env * r.uniform(40, 82) * (0.6 + 0.4 * math.sin(x / 23 + fase)))
            figs.append(("line", [(x, 100 - alto), (x, 100 + alto)], c1, 4))
            x += 9
        x += r.uniform(30, 60)
    figs.append(("line", [(0, 100), (W, 100)], c2, 1.5))
    return figs


def multitud(r, c1, c2, fondo):
    """Una multitud de espaldas que mira hacia el frente, con algunos brazos en alto."""
    figs = []
    for k, (base, color) in enumerate(((150, c2), (190, c1))):
        cabezas, cuerpos, brazos = [], [], []
        x = r.uniform(-10, 20)
        while x < W + 10:
            s = r.uniform(14, 18)
            cabezas.append(("circle", x, base - 46, s, color))
            cuerpos.append(("poly", _arco(x, base, s * 1.9, math.pi, TAU, n=5), color))
            if k > 0 and r.random() < 0.15:
                lado = r.choice([-1, 1])
                brazos.append(("line", [(x + lado * s, base - 34), (x + lado * s * 1.8, base - 84)], color, 6))
            x += s * 2.8 + r.uniform(0, 10)
        figs += cuerpos + cabezas + brazos
    return figs


def _megafono(x, y, s, ang, c1, c2):
    return [("poly", _colocar([(0, -s * 0.18), (s, -s * 0.5), (s, s * 0.5), (0, s * 0.18)], x, y, ang), c1),
            ("poly", _colocar([(-s * 0.25, -s * 0.16), (0, -s * 0.18), (0, s * 0.18), (-s * 0.25, s * 0.16)], x, y, ang), c1),
            ("line", _colocar([(-s * 0.1, s * 0.15), (-s * 0.05, s * 0.5)], x, y, ang), c1, 4)]


def megafonos(r, c1, c2, fondo):
    """Megáfonos que lanzan arcos de sonido en distintas direcciones."""
    figs = []
    n = r.randint(3, 5)
    xs, paso = _puntos_repartidos(r, n, 90)
    for x in xs:
        s = r.uniform(50, 72)
        y = r.uniform(70, 130)
        ang = r.uniform(-0.5, 0.3)
        figs += _megafono(x - s * 0.4, y, s, ang, c1, c2)
        boca = _colocar([(s, 0)], x - s * 0.4, y, ang)[0]
        for k in range(1, 4):
            figs.append(("line", _arco(boca[0], boca[1], 14 * k, ang - 0.6, ang + 0.6, n=6), c2, 2.5))
    return figs


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "atril": ("Atril", atril),
    "ondas_de_voz": ("Ondas de voz", ondas_de_voz),
    "multitud": ("Multitud", multitud),
    "megafonos": ("Megáfonos", megafonos),
}
