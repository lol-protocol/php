"""Motivos de «Periodismo» (tipo de texto)."""
from .trazos import H, W, elipse, _puntos_repartidos, rect_girado


def columnas_de_periodico(r, c1, c2, fondo):
    """Página de periódico: columnas de renglones, una foto, filetes y un titular en bloque."""
    figs = []
    x = 20.0
    while x < W - 40:
        ancho = r.uniform(90, 150)
        y = 20.0
        if r.random() < 0.3:
            alto = r.uniform(50, 90)
            figs.append(("rect", x, y, ancho, alto, c2))
            y += alto + 10
        if r.random() < 0.4:
            figs.append(("rect", x, y, ancho, 12, c1))
            y += 22
        while y < 178:
            largo = ancho if r.random() < 0.85 else ancho * r.uniform(0.4, 0.8)
            figs.append(("line", [(x, y), (x + largo, y)], c1, 3))
            y += 9
        x += ancho + 14
        if x < W - 40:
            figs.append(("line", [(x - 7, 20), (x - 7, 180)], c2, 1.2))
    return figs


def titulares(r, c1, c2, fondo):
    """Titulares en bloques gruesos sobre periódicos doblados, con la fecha arriba y una foto al lado."""
    figs = []
    n = r.randint(3, 4)
    xs, paso = _puntos_repartidos(r, n, 50)
    for x in xs:
        ancho = paso * r.uniform(0.75, 0.9)
        x0 = x - ancho / 2
        ang = r.uniform(-0.06, 0.06)
        figs.append(rect_girado(x, 100, ancho, 170, ang, c2))
        figs.append(rect_girado(x, 100, ancho - 10, 160, ang, fondo))
        y = 34
        figs.append(("line", [(x0 + 12, y), (x0 + ancho - 12, y)], c1, 1.5))
        y += 14
        for _ in range(r.randint(1, 2)):
            figs.append(("rect", x0 + 12, y, (ancho - 24) * r.uniform(0.6, 1), 16, c1))
            y += 24
        foto = r.random() < 0.6
        ancho_txt = (ancho - 24) * (0.55 if foto else 1)
        if foto:
            figs.append(("rect", x0 + 18 + ancho_txt, y, ancho - 30 - ancho_txt, 170 - y, c2))
        while y < 168:
            figs.append(("line", [(x0 + 12, y), (x0 + 12 + ancho_txt, y)], c1, 2.5))
            y += 8
    return figs


def _microfono(x, y, s, c1, c2):
    return [elipse(x, y, s * 0.42, s * 0.6, 0, c1, n=14),
            ("line", [(x - s * 0.42, y - s * 0.1), (x + s * 0.42, y - s * 0.1)], c2, 1.5),
            ("line", [(x - s * 0.42, y + s * 0.15), (x + s * 0.42, y + s * 0.15)], c2, 1.5),
            ("line", [(x - s * 0.6, y + s * 0.1), (x - s * 0.6, y + s * 0.55), (x + s * 0.6, y + s * 0.55),
                      (x + s * 0.6, y + s * 0.1)], c1, 3),
            ("line", [(x, y + s * 0.55), (x, y + s * 1.1)], c1, 3)]


def microfonos(r, c1, c2, fondo):
    """Micrófonos de prensa que se acercan desde los lados, como en una rueda de prensa."""
    figs = []
    n = r.randint(5, 8)
    xs, paso = _puntos_repartidos(r, n, 60)
    for x in xs:
        s = r.uniform(30, min(48, paso * 0.45))
        y = r.uniform(50, 110)
        figs += _microfono(x, y, s, c1, c2)
        figs.append(("line", [(x, y + s * 1.1), (x + r.uniform(-60, 60), H)], c1, 2.5))
    return figs


def teclas(r, c1, c2, fondo):
    """Teclas redondas de máquina de escribir en hileras escalonadas, con la barra espaciadora."""
    aros, centros, marcadas = [], [], []
    rad = r.uniform(17, 22)
    paso = rad * 2.6
    filas = [44, 44 + paso * 0.95, 44 + paso * 1.9]
    for k, y in enumerate(filas):
        x = 30 + k * paso * 0.45 + r.uniform(0, paso)
        while x < W - 30:
            aros.append(("ring", x, y, rad, c1, 3))
            # Algunas teclas resaltadas en el color secundario.
            if r.random() < 0.12:
                marcadas.append(("circle", x, y, rad * 0.55, c2))
            else:
                centros.append(("circle", x, y, rad * 0.55, c1))
            x += paso
    # Agrupadas por tipo y color, para que el SVG pese poco.
    return aros + centros + marcadas + [("rect", r.uniform(300, 600), filas[-1] + paso * 0.75, r.uniform(380, 520), 16, c1)]


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "columnas_de_periodico": ("Columnas de periódico", columnas_de_periodico),
    "titulares": ("Titulares", titulares),
    "microfonos": ("Micrófonos", microfonos),
    "teclas": ("Teclas", teclas),
}
