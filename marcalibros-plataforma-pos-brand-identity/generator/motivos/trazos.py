"""El lienzo y las figuras con que se dibujan los motivos: hojas, elipses, estrellas, arcos, olas…"""
import math

W, H = 1400, 200
TAU = 2 * math.pi


def _girar(x, y, ang):
    c, s = math.cos(ang), math.sin(ang)
    return x * c - y * s, x * s + y * c


def _colocar(pts, cx, cy, ang=0.0):
    out = []
    for x, y in pts:
        gx, gy = _girar(x, y, ang)
        out.append((cx + gx, cy + gy))
    return out


def hoja(cx, cy, largo, ancho, ang, color, n=3):
    """Hoja o pétalo que nace en (cx, cy) y apunta hacia `ang`."""
    sup = [(largo * k / n, (ancho / 2) * math.sin(math.pi * k / n)) for k in range(n + 1)]
    inf = [(x, -y) for x, y in reversed(sup)][1:-1]
    return ("poly", _colocar(sup + inf, cx, cy, ang), color)


def elipse(cx, cy, rx, ry, ang, color, n=12):
    pts = [(rx * math.cos(TAU * k / n), ry * math.sin(TAU * k / n)) for k in range(n)]
    return ("poly", _colocar(pts, cx, cy, ang), color)


def rect_girado(cx, cy, ancho, alto, ang, color):
    a, b = ancho / 2, alto / 2
    return ("poly", _colocar([(-a, -b), (a, -b), (a, b), (-a, b)], cx, cy, ang), color)


def estrella(cx, cy, s, color, puntas=4, k=0.3):
    pts = []
    for j in range(puntas * 2):
        rad = s if j % 2 == 0 else s * k
        a = -math.pi / 2 + j * math.pi / puntas
        pts.append((cx + rad * math.cos(a), cy + rad * math.sin(a)))
    return ("poly", pts, color)


def flor(cx, cy, rad, petalos, c_petalo, c_centro, fase=0.0):
    """Flor de pétalos redondos. Devuelve (pétalos, centro) para ordenar por color."""
    pet = [("circle", cx + 0.62 * rad * math.cos(fase + TAU * k / petalos),
            cy + 0.62 * rad * math.sin(fase + TAU * k / petalos), rad * 0.4, c_petalo)
           for k in range(petalos)]
    return pet, ("circle", cx, cy, rad * 0.26, c_centro)


def mariposa(cx, cy, s, ang, c_alas, c_cuerpo):
    figs = []
    for lado in (1, -1):
        for ox, oy, rx, ry, rot in ((0.55, -0.35, 0.6, 0.38, -0.5), (0.42, 0.42, 0.38, 0.3, 0.4)):
            pts = []
            for k in range(10):
                t = TAU * k / 10
                qx, qy = _girar(rx * math.cos(t), ry * math.sin(t), rot)
                pts.append((lado * (ox + qx) * s, (oy + qy) * s))
            figs.append(("poly", _colocar(pts, cx, cy, ang), c_alas))
    figs.append(("line", _colocar([(0, -0.5 * s), (0, 0.6 * s)], cx, cy, ang), c_cuerpo, 2))
    return figs


def murcielago(cx, cy, s, color):
    pts = [(0, 0), (-0.4, -0.5), (-1.0, -0.3), (-0.8, 0.2), (-0.5, 0.0), (-0.25, 0.3), (0, 0.1),
           (0.25, 0.3), (0.5, 0.0), (0.8, 0.2), (1.0, -0.3), (0.4, -0.5)]
    return ("poly", [(cx + x * s, cy + y * s) for x, y in pts], color)


def colinas(r, base, amp, color, paso=20):
    fase = r.uniform(0, TAU)
    pts = [(0, H)]
    for x in range(0, W + 1, paso):
        pts.append((x, base + amp * math.sin(x / 180 + fase) + amp * 0.45 * math.sin(x / 67 + 2 * fase)))
    pts.append((W, H))
    return ("poly", pts, color)


def onda(y0, amp, lam, fase, paso=14):
    return [(x, y0 + amp * math.sin(TAU * x / lam + fase)) for x in range(-10, W + 11, paso)]


def espiral(cx, cy, r0, r1, vueltas, ang0=0.0, sentido=1, n=28):
    pts = []
    for k in range(n + 1):
        t = k / n
        rad = r0 + (r1 - r0) * t
        a = ang0 + sentido * TAU * vueltas * t
        pts.append((cx + rad * math.cos(a), cy + rad * math.sin(a)))
    return pts


def ogiva(x, ancho, y_base, y_arranque, n=5):
    """Arco apuntado equilátero entre x y x + ancho, con arranque en y_arranque."""
    pts = [(x, y_base), (x, y_arranque)]
    for k in range(1, n + 1):
        a = math.pi - (math.pi / 3) * k / n
        pts.append((x + ancho + ancho * math.cos(a), y_arranque - ancho * math.sin(a)))
    for k in range(1, n + 1):
        a = math.pi / 3 - (math.pi / 3) * k / n
        pts.append((x + ancho * math.cos(a), y_arranque - ancho * math.sin(a)))
    pts.append((x + ancho, y_base))
    return pts


def espejar(figs):
    """Refleja las figuras de izquierda a derecha."""
    out = []
    for g in figs:
        k = g[0]
        if k == "rect":
            out.append(("rect", W - g[1] - g[3], g[2], g[3], g[4], g[5]))
        elif k == "circle":
            out.append(("circle", W - g[1], g[2], g[3], g[4]))
        elif k == "poly":
            out.append(("poly", [(W - x, y) for x, y in g[1]], g[2]))
        elif k == "line":
            out.append(("line", [(W - x, y) for x, y in g[1]], g[2], g[3]))
        elif k == "ring":
            out.append(("ring", W - g[1], g[2], g[3], g[4], g[5]))
    return out


def _cerrada(pts):
    return list(pts) + [pts[0]]


def _elipse_linea(cx, cy, rx, ry, ang=0.0, n=24):
    """Contorno de una elipse como línea cerrada."""
    pts = [(rx * math.cos(TAU * k / n), ry * math.sin(TAU * k / n)) for k in range(n)]
    return _cerrada(_colocar(pts, cx, cy, ang))


def _rect_pts(x, y, w, h):
    return [(x, y), (x + w, y), (x + w, y + h), (x, y + h)]


def _arco(cx, cy, rad, a0, a1, n=8):
    return [(cx + rad * math.cos(a0 + (a1 - a0) * k / n), cy + rad * math.sin(a0 + (a1 - a0) * k / n))
            for k in range(n + 1)]


def _puntos_repartidos(r, n, margen=40):
    """n posiciones x repartidas a lo ancho, con un poco de desorden."""
    paso = (W - 2 * margen) / n
    return [margen + (k + 0.5) * paso + r.uniform(-0.12, 0.12) * paso for k in range(n)], paso
