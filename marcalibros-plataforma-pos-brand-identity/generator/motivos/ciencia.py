"""Motivos de «Tratados científicos» (tipo de texto)."""
import math

from .trazos import H, TAU, W, _cerrada, _colocar, _elipse_linea, estrella


def orbitas(r, c1, c2, fondo):
    """Sistema de órbitas elípticas alrededor de una estrella, con planetas."""
    cx, cy = r.uniform(500, 900), 100
    figs, planetas = [], []
    n = r.randint(5, 7)
    for k in range(n):
        rx = 90 + k * (640 - 90) / (n - 1) * r.uniform(0.9, 1.05)
        ry = min(92, 20 + k * 15 * r.uniform(0.9, 1.1))
        ang = r.uniform(-0.1, 0.1)
        figs.append(("line", _elipse_linea(cx, cy, rx, ry, ang, max(24, int(rx / 11))), c2 if k % 2 else c1, 1.8))
        t = r.uniform(0, TAU)
        px, py = _colocar([(rx * math.cos(t), ry * math.sin(t))], cx, cy, ang)[0]
        planetas.append(("circle", px, py, r.uniform(4, 9), c1 if k % 2 else c2))
    estrellas = [estrella(r.uniform(10, W - 10), r.uniform(10, H - 10), r.uniform(2.5, 5), c2, 4, 0.3)
                 for _ in range(r.randint(10, 16))]
    return estrellas + figs + [("circle", cx, cy, 17, c1), ("ring", cx, cy, 25, c1, 1.6)] + planetas


def hexagonos(r, c1, c2, fondo):
    """Red de hexágonos como una molécula: algunos contornos, algunos rellenos y átomos en los vértices."""
    rad = 30
    ancho, alto = math.sqrt(3) * rad, 1.5 * rad
    contornos, rellenos, atomos = [], [], []
    for j in range(-1, int(H / alto) + 2):
        for i in range(-1, int(W / ancho) + 2):
            cx = i * ancho + (ancho / 2 if j % 2 else 0)
            cy = j * alto + 10
            v = r.random()
            if v > 0.42:
                continue
            pts = [(cx + rad * math.cos(math.pi / 6 + TAU * k / 6), cy + rad * math.sin(math.pi / 6 + TAU * k / 6))
                   for k in range(6)]
            if v < 0.08:
                rellenos.append(("poly", pts, c2))
            else:
                contornos.append(("line", _cerrada(pts), c1, 2.4))
            if v < 0.16:
                px, py = pts[r.randrange(6)]
                atomos.append(("circle", px, py, 6, c1))
    return rellenos + contornos + atomos


def grafica_datos(r, c1, c2, fondo):
    """Barras, curva de tendencia con marcadores y ejes: un gráfico de resultados."""
    figs, curva, marcas = [], [], []
    base, izq, der = 168, 36, W - 30
    for y in (48, 88, 128):
        figs.append(("line", [(izq, y), (der, y)], c2, 1.2))
    f1, f2, f3 = r.uniform(0.004, 0.009), r.uniform(0.012, 0.02), r.uniform(0, TAU)
    barras = []
    x = izq + 12
    while x < der - 16:
        v = 0.55 + 0.3 * math.sin(f1 * x + f3) + 0.12 * math.sin(f2 * x) + r.uniform(-0.05, 0.05)
        alto = max(10, v * 110)
        barras.append(("rect", x, base - alto, 18, alto, c2))
        curva.append((x + 9, base - alto - 14 - 8 * math.sin(f1 * x * 1.7)))
        x += 32
    for i in range(len(curva)):
        if i % 2 == 0:
            marcas.append(("ring", curva[i][0], curva[i][1], 5, c1, 2.4))
    ejes = [("line", [(izq, 24), (izq, base), (der, base)], c1, 3)]
    return figs + barras + [("line", curva, c1, 2.8)] + marcas + ejes


def _dendrograma(r, ys, x0, xfin, figs, puntas, c1, c2):
    """Dibuja un árbol de ramas en ángulo recto; devuelve la y de su raíz."""
    if len(ys) == 1:
        figs.append(("line", [(x0, ys[0]), (xfin, ys[0])], c1, 2.2))
        puntas.append(("circle", xfin, ys[0], 4, c2))
        return ys[0]
    k = r.randint(1, len(ys) - 1)
    xn = x0 + (xfin - x0) * r.uniform(0.18, 0.42)
    ya = _dendrograma(r, ys[:k], xn, xfin, figs, puntas, c1, c2)
    yb = _dendrograma(r, ys[k:], xn, xfin, figs, puntas, c1, c2)
    y = (ya + yb) / 2
    figs.append(("line", [(x0, y), (xn, y)], c1, 2.2))
    figs.append(("line", [(xn, ya), (xn, yb)], c1, 2.2))
    return y


def arbol_filogenetico(r, c1, c2, fondo):
    """Árboles de ramas en ángulo recto, como los de clasificación de especies."""
    n = r.randint(2, 3)
    ancho = W / n
    figs, puntas = [], []
    for k in range(n):
        hojas_ = r.randint(7, 10)
        ys = [16 + i * (H - 32) / (hojas_ - 1) for i in range(hojas_)]
        _dendrograma(r, ys, k * ancho + 20, (k + 1) * ancho - 30, figs, puntas, c1, c2)
    return figs + puntas


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "orbitas": ("Órbitas", orbitas),
    "hexagonos": ("Hexágonos", hexagonos),
    "grafica_datos": ("Gráfica de datos", grafica_datos),
    "arbol_filogenetico": ("Árbol filogenético", arbol_filogenetico),
}
