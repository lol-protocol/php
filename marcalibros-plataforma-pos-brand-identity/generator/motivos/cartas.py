"""Motivos de «Cartas y epistolares» (tipo de texto)."""
import math

from .trazos import H, TAU, W, _cerrada, _colocar, estrella, hoja, _puntos_repartidos, _rect_pts


def sobres(r, c1, c2, fondo):
    """Sobres ligeramente girados: unos de frente, con estampilla y dirección; otros por detrás, con solapa y lacre."""
    n = r.randint(6, 7)
    slot = W / n
    cuerpos, contornos, detalles, adornos = [], [], [], []
    for k in range(n):
        cx, cy = (k + 0.5) * slot + r.uniform(-4, 4), r.uniform(92, 108)
        w = r.uniform(0.66, 0.8) * slot
        h = w * r.uniform(0.62, 0.7)
        ang = r.uniform(-0.28, 0.28)
        cuerpos.append(("poly", _colocar(_rect_pts(-w / 2, -h / 2, w, h), cx, cy, ang), c1))
        contornos.append(("line", _colocar(_cerrada(_rect_pts(-w / 2, -h / 2, w, h)), cx, cy, ang), fondo, 2.4))
        if r.random() < 0.5:
            adornos.append(("poly", _colocar(_rect_pts(w / 2 - 32, -h / 2 + 8, 22, 26), cx, cy, ang), c2))
            for j in range(3):
                detalles.append(("line", _colocar([(-w / 2 + 14, h / 2 - 34 + j * 11), (-w / 2 + 14 + (w * 0.42) * (1 - 0.18 * j), h / 2 - 34 + j * 11)],
                                                  cx, cy, ang), fondo, 3))
        else:
            detalles.append(("line", _colocar([(-w / 2, -h / 2), (0, h * 0.08), (w / 2, -h / 2)], cx, cy, ang), fondo, 2.4))
            gx, gy = _colocar([(0, h * 0.08)], cx, cy, ang)[0]
            adornos.append(("circle", gx, gy, 9, c2))
    return cuerpos + contornos + detalles + adornos


def estampillas(r, c1, c2, fondo):
    """Estampillas de bordes perforados con imágenes sencillas."""
    n = r.randint(5, 7)
    slot = W / n
    cuerpos, perforaciones, marcos, imagenes = [], [], [], []
    for k in range(n):
        w, h = r.uniform(0.62, 0.8) * slot, r.uniform(100, 156)
        x, y = (k + 0.5) * slot - w / 2, r.uniform(10, H - 10 - h)
        cuerpos.append(("rect", x, y, w, h, c1))
        for px in range(int(x + 8), int(x + w - 4), 16):
            perforaciones += [("rect", px - 3, y - 3, 6, 6, fondo), ("rect", px - 3, y + h - 3, 6, 6, fondo)]
        for py in range(int(y + 8), int(y + h - 4), 16):
            perforaciones += [("rect", x - 3, py - 3, 6, 6, fondo), ("rect", x + w - 3, py - 3, 6, 6, fondo)]
        marcos.append(("line", _cerrada(_rect_pts(x + 10, y + 10, w - 20, h - 20)), fondo, 2))
        marcos.append(("line", [(x + 18, y + h - 22), (x + w - 18, y + h - 22)], fondo, 3))
        cx, cy = x + w / 2, y + 10 + (h - 40) / 2 + 4
        tipo = r.randint(0, 2)
        if tipo == 0:
            imagenes.append(("circle", cx - w * 0.12, cy - h * 0.1, w * 0.12, c2))
            imagenes.append(("poly", [(x + 14, y + h - 30), (cx - 4, cy), (cx + w * 0.2, y + h - 30)], c2))
        elif tipo == 1:
            imagenes.append(estrella(cx, cy, min(w, h) * 0.26, c2, 5, 0.45))
        else:
            for j in range(3):
                imagenes.append(("rect", cx - w * 0.24 + j * w * 0.17, cy + h * 0.1 - (j + 1) * h * 0.07, w * 0.12, (j + 1) * h * 0.14, c2))
    return cuerpos + perforaciones + marcos + imagenes


def lacre(r, c1, c2, fondo):
    """Sellos de lacre irregulares sobre una cinta ondulada, con gotas de cera."""
    y0, amp = r.uniform(88, 112), r.uniform(10, 24)
    lam, fase = r.uniform(500, 900), r.uniform(0, TAU)

    def cinta(x):
        return y0 + amp * math.sin(TAU * x / lam + fase)

    xs = list(range(-10, W + 30, 30))
    figs = [("poly", [(x, cinta(x) - 11) for x in xs] + [(x, cinta(x) + 11) for x in reversed(xs)], c2)]
    n = r.randint(4, 6)
    centros, paso = _puntos_repartidos(r, n, 70)
    for cx in centros:
        rad = min(r.uniform(30, 48), paso * 0.4)
        cy = cinta(cx)
        pts = [(cx + rad * (1 + r.uniform(-0.15, 0.15)) * math.cos(TAU * k / 16),
                cy + rad * (1 + r.uniform(-0.15, 0.15)) * math.sin(TAU * k / 16)) for k in range(16)]
        figs.append(("poly", pts, c1))
        if r.random() < 0.7:
            gx = cx + r.uniform(-0.5, 0.5) * rad
            figs.append(("line", [(gx, cy + rad * 0.8), (gx, cy + rad * 0.8 + r.uniform(14, 30))], c1, 5))
            figs.append(("circle", gx, cy + rad * 0.8 + r.uniform(30, 40), r.uniform(4, 6), c1))
        figs.append(("ring", cx, cy, rad * 0.62, fondo, 2.4))
        figs.append(hoja(cx, cy + rad * 0.3, rad * 0.55, rad * 0.3, -math.pi / 2 - 0.5, fondo, 2))
        figs.append(hoja(cx, cy + rad * 0.3, rad * 0.55, rad * 0.3, -math.pi / 2 + 0.5, fondo, 2))
    return figs


def plumas(r, c1, c2, fondo):
    """Plumas de escribir que dejan líneas de letra cursiva."""
    figs, plumas_ = [], []
    for y0 in (104 + r.uniform(-6, 6), 168 + r.uniform(-4, 4)):
        a, b = r.uniform(6.5, 8), r.uniform(13, 16)
        x0 = r.uniform(20, 90)
        fin = r.uniform(0.4, 0.8) * W
        pts, t = [], 0.0
        while x0 + a * t - b * math.sin(t) < fin:
            pts.append((x0 + a * t - b * math.sin(t), y0 + 11 * math.cos(t)))
            t += 0.55
        figs.append(("line", pts, c2, 2.4))
        xe, ye = pts[-1]
        largo = r.uniform(120, 160)
        ang = -r.uniform(0.45, 0.6)
        plumas_.append(hoja(xe, ye, largo, largo * 0.2, ang, c1, 4))
        plumas_.append(("line", [(xe, ye), (xe + largo * 0.97 * math.cos(ang), ye + largo * 0.97 * math.sin(ang))], fondo, 1.8))
    return figs + plumas_


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "sobres": ("Sobres", sobres),
    "estampillas": ("Estampillas", estampillas),
    "lacre": ("Lacre", lacre),
    "plumas": ("Plumas", plumas),
}
