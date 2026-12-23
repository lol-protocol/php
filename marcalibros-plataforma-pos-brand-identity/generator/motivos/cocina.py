"""Motivos de «Recetas y cocina» (tipo de texto)."""
import math

from .trazos import TAU, W, elipse, espiral, estrella, hoja, _puntos_repartidos


def especias(r, c1, c2, fondo):
    """Cuencos con montoncitos de especias sobre la mesa, y algún anís estrellado suelto."""
    n = r.randint(6, 8)
    centros, paso = _puntos_repartidos(r, n, 60)
    mesa = [("rect", 0, 182, W, 18, c1)]
    cuencos, montones, motas, anises = [], [], [], []
    for cx in centros:
        w = min(r.uniform(104, 142), paso * 0.86)
        borde = 182 - w * 0.4
        cuencos.append(("poly", [(cx + w / 2 * math.cos(t), borde + w * 0.4 * math.sin(t))
                                 for t in [math.pi * j / 8 for j in range(9)]], c1))
        alto = r.uniform(0.18, 0.34) * w
        montones.append(("poly", [(cx + w * 0.42 * math.cos(t), borde - alto * math.sin(t))
                                  for t in [math.pi * j / 8 for j in range(9)]], c2))
        for _ in range(r.randint(2, 4)):
            motas.append(("circle", cx + r.uniform(-0.28, 0.28) * w, borde - r.uniform(0.2, 0.7) * alto, 2.6, fondo))
    ristras = []
    for k in range(len(centros) - 1):
        x = (centros[k] + centros[k + 1]) / 2
        if r.random() < 0.7:
            anises.append(estrella(x, r.uniform(150, 168), r.uniform(8, 12), c1, 8, 0.5))
        if r.random() < 0.65:
            largo = r.uniform(50, 90)
            ristras.append(("line", [(x, 0), (x, largo)], c1, 2))
            for j in range(int(largo // 22)):
                anises.append(elipse(x + (4 if j % 2 else -4), 18 + j * 22, 7, 12, 0.1 if j % 2 else -0.1, c2, 8))
    return mesa + ristras + cuencos + montones + motas + anises


def _tenedor(x, y0, y1, c):
    return [("line", [(x, y1), (x, y0 + 30)], c, 3.2),
            ("line", [(x - 8, y0), (x - 8, y0 + 28), (x + 8, y0 + 28), (x + 8, y0)], c, 2.6),
            ("line", [(x, y0), (x, y0 + 28)], c, 2.6)]


def platos(r, c1, c2, fondo):
    """Platos vistos desde arriba, cada uno con su comida y sus cubiertos."""
    n = r.randint(4, 5)
    centros, paso = _puntos_repartidos(r, n, 70)
    cy = 100
    base, interior, comida, cubiertos = [], [], [], []
    for cx in centros:
        rad = min(r.uniform(66, 82), paso * 0.36)
        base.append(("circle", cx, cy, rad, c1))
        interior.append(("circle", cx, cy, rad * 0.84, fondo))
        interior.append(("ring", cx, cy, rad * 0.62, c2, 2))
        tipo = r.randint(0, 2)
        if tipo == 0:
            for _ in range(6):
                a, d = r.uniform(0, TAU), r.uniform(0, rad * 0.4)
                comida.append(("circle", cx + d * math.cos(a), cy + d * math.sin(a), r.uniform(5, 8), c2))
        elif tipo == 1:
            for k in range(3):
                comida.append(hoja(cx, cy, rad * 0.5, rad * 0.22, TAU * k / 3 + r.uniform(0, 1), c1, 2))
        else:
            comida.append(("line", espiral(cx, cy, 3, rad * 0.46, 2.5, r.uniform(0, TAU), 1, 36), c1, 4))
        cubiertos += _tenedor(cx - rad - 20, cy - 52, cy + 56, c1)
        cubiertos.append(("poly", [(cx + rad + 14, cy + 56), (cx + rad + 14, cy - 52), (cx + rad + 26, cy - 36),
                                   (cx + rad + 26, cy + 56)], c1))
    return base + interior + comida + cubiertos


def frutas(r, c1, c2, fondo):
    """Manzanas, peras, limones y cerezas repartidas en dos hileras."""
    n = r.randint(10, 13)
    xs, paso = _puntos_repartidos(r, n, 30)
    cuerpos1, cuerpos2, tallos, hojas, brillos = [], [], [], [], []
    for k, cx in enumerate(xs):
        rad = r.uniform(22, 32)
        cy = (58 if k % 2 == 0 else 142) + r.uniform(-10, 10)
        tipo = r.choice(["manzana", "pera", "limon", "cerezas"])
        cuerpos = cuerpos1 if (tipo != "limon" and r.random() < 0.8) else cuerpos2
        if tipo == "manzana":
            cuerpos += [("circle", cx - 0.3 * rad, cy, 0.78 * rad, c1 if cuerpos is cuerpos1 else c2),
                        ("circle", cx + 0.3 * rad, cy, 0.78 * rad, c1 if cuerpos is cuerpos1 else c2)]
            tope = (cx, cy - 0.7 * rad)
        elif tipo == "pera":
            col = c1 if cuerpos is cuerpos1 else c2
            cuerpos += [("circle", cx, cy + 0.3 * rad, 0.82 * rad, col), ("circle", cx, cy - 0.5 * rad, 0.5 * rad, col)]
            tope = (cx, cy - 1.0 * rad)
        elif tipo == "limon":
            cuerpos2.append(elipse(cx, cy, rad * 1.15, rad * 0.78, r.uniform(-0.5, 0.5), c2, 10))
            tope = (cx, cy - 0.8 * rad)
        else:
            col = c1 if cuerpos is cuerpos1 else c2
            cuerpos += [("circle", cx - 0.55 * rad, cy + 0.5 * rad, 0.55 * rad, col),
                        ("circle", cx + 0.55 * rad, cy + 0.6 * rad, 0.55 * rad, col)]
            tallos += [("line", [(cx - 0.55 * rad, cy + 0.5 * rad), (cx, cy - 0.8 * rad)], c1, 2),
                       ("line", [(cx + 0.55 * rad, cy + 0.6 * rad), (cx, cy - 0.8 * rad)], c1, 2)]
            tope = (cx, cy - 0.8 * rad)
        if tipo != "limon":
            brillos.append(("circle", cx - 0.45 * rad, cy - 0.15 * rad, 0.11 * rad + 1, fondo))
        if tipo in ("manzana", "pera"):
            tallos.append(("line", [tope, (tope[0] + 3, tope[1] - 9)], c1, 3))
        hojas.append(hoja(tope[0] + 2, tope[1] - 5, rad * 0.8, rad * 0.4, -0.5 - r.uniform(0, 0.6), c2, 2))
    return cuerpos1 + cuerpos2 + tallos + hojas + brillos


def ollas_y_vapor(r, c1, c2, fondo):
    """Ollas con tapa sobre el fuego y columnas de vapor que suben."""
    n = r.randint(4, 6)
    centros, paso = _puntos_repartidos(r, n, 70)
    cuerpos, tapas, vapor, asas = [], [], [], []
    base = 190
    for cx in centros:
        w, h = min(r.uniform(90, 140), paso * 0.78), r.uniform(46, 76)
        cuerpos.append(("poly", [(cx - w / 2, base - h), (cx + w / 2, base - h), (cx + w / 2 - 8, base), (cx - w / 2 + 8, base)], c1))
        asas.append(("rect", cx - w / 2 - 16, base - h + 10, 18, 8, c1))
        asas.append(("rect", cx + w / 2 - 2, base - h + 10, 18, 8, c1))
        tapas.append(("poly", [(cx + 0.47 * w * math.cos(t), base - h - 0.2 * w * math.sin(t))
                               for t in [math.pi * j / 8 for j in range(9)]], c2))
        tapas.append(("circle", cx, base - h - 0.2 * w - 4, 6, c2))
        ytope = base - h - 0.2 * w - 16
        for dx in (-w * 0.16, 0, w * 0.16):
            fase = r.uniform(0, TAU)
            vapor.append(("line", [(cx + dx + 7 * math.sin(fase + k * 1.1), ytope - k * 13) for k in range(5)], c2, 3))
    return cuerpos + asas + tapas + vapor


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "especias": ("Especias", especias),
    "platos": ("Platos", platos),
    "frutas": ("Frutas", frutas),
    "ollas_y_vapor": ("Ollas y vapor", ollas_y_vapor),
}
