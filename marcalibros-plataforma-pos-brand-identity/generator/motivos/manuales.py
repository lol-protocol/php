"""Motivos de «Manuales» (tipo de texto)."""
import math

from .trazos import H, TAU, W, _cerrada, _puntos_repartidos, _rect_pts


def _engranaje(cx, cy, rad, dientes, ang, color, fondo, diente):
    paso = TAU / dientes
    raiz = rad - diente
    pts = []
    for k in range(dientes):
        a = ang + k * paso
        for frac, rr in ((-0.5, raiz), (-0.17, rad), (0.17, rad)):
            pts.append((cx + rr * math.cos(a + frac * paso), cy + rr * math.sin(a + frac * paso)))
    return [("poly", pts, color), ("circle", cx, cy, raiz * 0.42, fondo), ("circle", cx, cy, raiz * 0.14, color)]


def engranajes(r, c1, c2, fondo):
    """Cadena de engranajes que encajan entre sí (mismo paso de diente)."""
    paso_diente = r.uniform(30, 36)
    profundidad = paso_diente * 0.3

    def dientes_de(rad):
        return max(7, round(TAU * rad / paso_diente))

    rad = r.uniform(52, 76)
    dientes = dientes_de(rad)
    rad = dientes * paso_diente / TAU
    x, y, ang = r.uniform(0, 40), r.uniform(80, 120), r.uniform(0, TAU)
    figs, k = [], 0
    while True:
        figs += _engranaje(x, y, rad, dientes, ang, c1 if k % 2 == 0 else c2, fondo, profundidad)
        if x - rad > W:
            break
        rad2 = r.uniform(50, 80)
        dientes2 = dientes_de(rad2)
        rad2 = dientes2 * paso_diente / TAU
        dist = rad + rad2 - profundidad * 0.9
        theta = r.uniform(-0.7, 0.7)
        if not 28 < y + dist * math.sin(theta) < 172:
            theta = -theta
        # El diente de un engranaje entra en el hueco del siguiente.
        fase1 = ((theta - ang) / (TAU / dientes)) % 1
        ang2 = theta + math.pi - (TAU / dientes2) * ((0.5 - fase1) % 1)
        x, y = x + dist * math.cos(theta), y + dist * math.sin(theta)
        rad, dientes, ang, k = rad2, dientes2, ang2, k + 1
    return figs


def plano_tecnico(r, c1, c2, fondo):
    """Cuadrícula de plano con vistas acotadas: círculos, piezas y líneas de cota."""
    figs = []
    paso = r.choice([25, 40, 50])
    for x in range(0, W + 1, paso):
        figs.append(("line", [(x, 0), (x, H)], c2, 1.2))
    for y in range(0, H + 1, paso):
        figs.append(("line", [(0, y), (W, y)], c2, 1.2))
    n = r.randint(3, 4)
    centros, ancho = _puntos_repartidos(r, n, 90)
    cotas, formas = [], []
    for cx in centros:
        s = r.uniform(34, 56)
        cy = 84 + r.uniform(-8, 8)
        tipo = r.choice(["circulo", "rect", "ele"])
        if tipo == "circulo":
            formas.append(("ring", cx, cy, s, c1, 2.5))
            formas.append(("ring", cx, cy, s * 0.5, c1, 2.5))
            formas.append(("line", [(cx - s - 12, cy), (cx + s + 12, cy)], c1, 1.5))
            formas.append(("line", [(cx, cy - s - 12), (cx, cy + s + 12)], c1, 1.5))
        elif tipo == "rect":
            formas.append(("line", _cerrada(_rect_pts(cx - s, cy - s * 0.7, 2 * s, 1.4 * s)), c1, 2.5))
            formas.append(("line", [(cx - s, cy - s * 0.7), (cx + s, cy + s * 0.7)], c1, 1.5))
            formas.append(("ring", cx, cy, s * 0.28, c1, 2.5))
        else:
            pts = [(cx - s, cy - s), (cx - s * 0.35, cy - s), (cx - s * 0.35, cy + s * 0.35),
                   (cx + s, cy + s * 0.35), (cx + s, cy + s), (cx - s, cy + s)]
            formas.append(("line", _cerrada(pts), c1, 2.5))
            formas.append(("ring", cx - s * 0.68, cy - s * 0.4, s * 0.14, c1, 2.5))
        y_cota = 168
        x0, x1 = cx - s, cx + s
        cotas.append(("line", [(x0, y_cota), (x1, y_cota)], c1, 1.8))
        cotas.append(("line", [(x0, y_cota - 10), (x0, y_cota + 10)], c1, 1.8))
        cotas.append(("line", [(x1, y_cota - 10), (x1, y_cota + 10)], c1, 1.8))
        cotas.append(("poly", [(x0, y_cota), (x0 + 10, y_cota - 3.5), (x0 + 10, y_cota + 3.5)], c1))
        cotas.append(("poly", [(x1, y_cota), (x1 - 10, y_cota - 3.5), (x1 - 10, y_cota + 3.5)], c1))
    return figs + formas + cotas


def regla(r, c1, c2, fondo):
    """Dos reglas graduadas y una barra de escala, como en un manual de medidas."""
    figs = []
    paso = r.choice([8, 10, 12])
    for i in range(W // paso + 1):
        largo = 36 if i % 10 == 0 else 24 if i % 5 == 0 else 13
        figs.append(("line", [(i * paso, 0), (i * paso, largo)], c1, 2))
    paso2 = r.choice([14, 16, 20])
    for i in range(W // paso2 + 1):
        largo = 30 if i % 4 == 0 else 15
        figs.append(("line", [(i * paso2, H), (i * paso2, H - largo)], c2, 2))
    # barra de escala: bloques alternados
    seg = r.choice([50, 70, 100])
    y, alto = 92, 14
    x = r.uniform(20, 80)
    k = 0
    while x + seg < W - 20:
        if k % 2 == 0:
            figs.append(("rect", x, y, seg, alto, c1))
        else:
            figs.append(("line", _cerrada(_rect_pts(x, y, seg, alto)), c1, 2))
        x += seg
        k += 1
    for j in range(r.randint(4, 6)):
        cx = r.uniform(60, W - 60)
        figs.append(("poly", [(cx - 8, 66), (cx + 8, 66), (cx, 82)], c2))
    return figs


def circuito(r, c1, c2, fondo):
    """Pistas de un circuito con giros a 45 grados, nodos y microchips."""
    pistas, nodos, chips, patas = [], [], [], []
    filas = 7
    for k in range(filas):
        y = 16 + 28 * k
        x, dy = r.uniform(-10, 50), 0
        pts = [(x, y)]
        nodos.append(("ring", x + 4, y, 5, c1, 2.2))
        while x < W + 5:
            x += r.uniform(70, 200)
            pts.append((x, y + dy))
            if r.random() < 0.65:
                nuevo = r.choice([-10, 0, 10])
                if nuevo != dy:
                    x += abs(nuevo - dy)
                    pts.append((x, y + nuevo))
                    dy = nuevo
                    if r.random() < 0.5:
                        nodos.append(("circle", x, y + nuevo, 3.5, c1))
        pistas.append(("line", pts, c1, 2.5))
    puestos = []
    for _ in range(r.randint(3, 4)):
        w, h = r.uniform(80, 120), r.uniform(50, 76)
        for _intento in range(30):
            x, y = r.uniform(60, W - 60 - w), r.uniform(20, H - 20 - h)
            if all(x > px + pw + 30 or px > x + w + 30 for px, pw in puestos):
                break
        else:
            continue
        puestos.append((x, w))
        chips.append(("rect", x, y, w, h, c2))
        chips.append(("circle", x + 9, y + 9, 3.5, fondo))
        for px in range(int(x + 14), int(x + w - 8), 15):
            patas.append(("line", [(px, y - 7), (px, y)], c1, 2.5))
            patas.append(("line", [(px, y + h), (px, y + h + 7)], c1, 2.5))
    return pistas + nodos + chips + patas


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "engranajes": ("Engranajes", engranajes),
    "plano_tecnico": ("Plano técnico", plano_tecnico),
    "regla": ("Regla", regla),
    "circuito": ("Circuito", circuito),
}
