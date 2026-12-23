"""Motivos de «Diccionarios y enciclopedias» (tipo de texto)."""
from .trazos import H, W, _cerrada, _colocar, _puntos_repartidos, rect_girado, _rect_pts


def lomos_de_libros(r, c1, c2, fondo):
    """Una estantería de tomos de enciclopedia del mismo alto, con bandas y números en los lomos."""
    figs = [("rect", 0, 182, W, 8, c1)]
    x = r.uniform(0, 30)
    while x < W:
        ancho = r.uniform(34, 52)
        alto = r.uniform(140, 160)
        color = r.choice([c1, c1, c2])
        figs.append(("rect", x, 182 - alto, ancho - 4, alto, color))
        for y in (182 - alto + 14, 182 - 22):
            figs.append(("rect", x + 4, y, ancho - 12, 4, fondo))
        figs.append(("rect", x + (ancho - 4) / 2 - 7, 182 - alto + 30, 14, 20, fondo))
        if r.random() < 0.15:
            x += ancho
            figs.append(rect_girado(x + 20, 182 - alto * 0.47, ancho - 4, alto, -0.2, c2))
            x += 30
        x += ancho
    return figs


def pestanas_indice(r, c1, c2, fondo):
    """Bordes de páginas con pestañas de índice escalonadas, como las de un diccionario grueso."""
    figs = []
    n = r.randint(2, 3)
    xs, paso = _puntos_repartidos(r, n, 140)
    for x in xs:
        ancho = paso * 0.75
        x0 = x - ancho / 2
        figs.append(("rect", x0, 30, ancho, 150, c1))
        for k in range(1, 9):
            figs.append(("line", [(x0 + ancho, 30 + k * 16), (x0 + ancho + 6, 30 + k * 16)], c2, 1))
        y = 34
        while y < 170:
            alto = r.uniform(12, 18)
            figs.append(("rect", x0 + ancho, y, r.uniform(14, 22), alto, r.choice([c1, c2])))
            y += alto + r.uniform(3, 8)
        for k in range(r.randint(6, 9)):
            figs.append(("line", [(x0 + 14, 46 + k * 15), (x0 + ancho * r.uniform(0.5, 0.92), 46 + k * 15)], fondo, 2.5))
    return figs


def _lupa(x, y, rad, ang, c1, c2):
    return [("ring", x, y, rad, c1, 5),
            ("line", _colocar([(rad + 2, 0), (rad * 2.1, 0)], x, y, ang), c1, 8)]


def lupas(r, c1, c2, fondo):
    """Lupas que se pasean sobre renglones de texto pequeño y lo agrandan donde caen."""
    figs = []
    for k in range(10):
        y = 24 + k * 17
        x = r.uniform(10, 40)
        while x < W - 30:
            largo = r.uniform(30, 90)
            figs.append(("line", [(x, y), (x + largo, y)], c2, 2))
            x += largo + r.uniform(10, 18)
    n = r.randint(3, 5)
    xs, _ = _puntos_repartidos(r, n, 90)
    for x in xs:
        rad = r.uniform(34, 50)
        y = r.uniform(70, 120)
        figs.append(("circle", x, y, rad, fondo))
        for k in range(3):
            yy = y - rad * 0.45 + k * rad * 0.45
            figs.append(("line", [(x - rad * 0.6, yy), (x + rad * 0.6, yy)], c1, 5))
        figs += _lupa(x, y, rad, r.uniform(0.4, 1.0), c1, c2)
    return figs


def fichero(r, c1, c2, fondo):
    """Cajones de fichero de biblioteca, con tiradores y tarjetas que asoman."""
    figs = []
    filas, cols = 2, r.randint(6, 9)
    margen = 30
    ancho = (W - 2 * margen) / cols
    alto = (H - 2 * 20) / filas
    for i in range(filas):
        for j in range(cols):
            x, y = margen + j * ancho, 20 + i * alto
            figs.append(("line", _cerrada(_rect_pts(x + 3, y + 3, ancho - 6, alto - 6)), c1, 3))
            figs.append(("rect", x + ancho / 2 - 16, y + alto * 0.55, 32, 9, c1))
            figs.append(("rect", x + ancho / 2 - 18, y + alto * 0.22, 36, 16, c2))
            if r.random() < 0.3:
                for k in range(r.randint(2, 4)):
                    figs.append(("rect", x + 10 + k * 7, y - 8 - k * 3, ancho - 26, 12, r.choice([c1, c2])))
    return figs


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "lomos_de_libros": ("Lomos de libros", lomos_de_libros),
    "pestanas_indice": ("Pestañas de índice", pestanas_indice),
    "lupas": ("Lupas", lupas),
    "fichero": ("Fichero", fichero),
}
