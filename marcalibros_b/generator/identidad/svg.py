"""Ayudas de dibujo SVG: números, texto vectorial, colinas y cipreses."""
import math

import texto as tx


def numero_svg(v):
    return f"{v:.1f}".rstrip("0").rstrip(".")


def rect_svg(x, y, w, h, redondeo=None, atributos=""):
    rx = "" if redondeo is None else f' rx="{numero_svg(redondeo)}"'
    return (f'<rect x="{numero_svg(x)}" y="{numero_svg(y)}" width="{numero_svg(w)}" height="{numero_svg(h)}"{rx}'
            + (f" {atributos}" if atributos else "") + "/>")


def documento_svg(w, h, cuerpo, titulo, vb=None):
    vb = vb or f"0 0 {w} {h}"
    return (f'<svg xmlns="http://www.w3.org/2000/svg" width="{w}" height="{h}" viewBox="{vb}" role="img">'
            f'<title>{titulo}</title>{cuerpo}</svg>\n')


def texto_svg(txt, x, y, tam, color, ancla="start"):
    ancho = tx.ancho_de_linea(txt, tam)
    x0 = x - (ancho if ancla == "end" else ancho / 2 if ancla == "middle" else 0)
    k, cur, partes = tam / tx.UNIDADES, 0, []
    for c in txt:
        if c != " ":
            partes.append(f'<path transform="translate({numero_svg(cur)} 0)" d="{tx.trazo(c)}"/>')
        cur += tx.avance(c)
    return (f'<g transform="translate({numero_svg(x0)} {numero_svg(y)}) scale({k:.4f})" fill="{color}" fill-rule="evenodd">'
            + "".join(partes) + "</g>")


def colinas_svg(rng, x0, x1, base, amp, paso=12):
    f = [(rng.uniform(0.8, 1.6), rng.uniform(0, 6.28), rng.uniform(0.35, 1)) for _ in range(3)]
    pts = []
    x = x0
    while x <= x1 + 0.01:
        t = (x - x0) / max(1, x1 - x0)
        y = base - amp * sum(a * (0.5 + 0.5 * math.sin(2 * math.pi * fr * t + ph)) for fr, ph, a in f) / sum(a for *_, a in f)
        pts.append((x, y))
        x += paso
    return pts


def poligono_cerrado(pts, y_fondo, color):
    d = "M" + "L".join(f"{numero_svg(x)} {numero_svg(y)}" for x, y in pts) + f"L{numero_svg(pts[-1][0])} {numero_svg(y_fondo)}L{numero_svg(pts[0][0])} {numero_svg(y_fondo)}Z"
    return f'<path d="{d}" fill="{color}"/>'


def cipres_svg(x, y, h, color):
    w = h * 0.16
    return f'<path d="M{numero_svg(x)} {numero_svg(y - h)}Q{numero_svg(x + w)} {numero_svg(y - h * 0.4)} {numero_svg(x + w * 0.7)} {numero_svg(y)}H{numero_svg(x - w * 0.7)}Q{numero_svg(x - w)} {numero_svg(y - h * 0.4)} {numero_svg(x)} {numero_svg(y - h)}Z" fill="{color}"/>'
