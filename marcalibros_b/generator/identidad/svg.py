"""Ayudas de dibujo SVG: números, texto vectorial, colinas y cipreses."""
import math

import texto as tx


def _n(v):
    return f"{v:.1f}".rstrip("0").rstrip(".")


def _svg(w, h, cuerpo, titulo, vb=None):
    vb = vb or f"0 0 {w} {h}"
    return (f'<svg xmlns="http://www.w3.org/2000/svg" width="{w}" height="{h}" viewBox="{vb}" role="img">'
            f'<title>{titulo}</title>{cuerpo}</svg>\n')


def texto_svg(txt, x, y, tam, color, ancla="start"):
    ancho = sum(tx.avance(c) for c in txt) * tam / 100
    x0 = x - (ancho if ancla == "end" else ancho / 2 if ancla == "middle" else 0)
    k, cur, partes = tam / 100, 0, []
    for c in txt:
        if c != " ":
            partes.append(f'<path transform="translate({_n(cur)} 0)" d="{tx.trazo(c)}"/>')
        cur += tx.avance(c)
    return (f'<g transform="translate({_n(x0)} {_n(y)}) scale({k:.4f})" fill="{color}" fill-rule="evenodd">'
            + "".join(partes) + "</g>")


def _colinas(rng, x0, x1, base, amp, color, paso=12):
    f = [(rng.uniform(0.8, 1.6), rng.uniform(0, 6.28), rng.uniform(0.35, 1)) for _ in range(3)]
    pts = []
    x = x0
    while x <= x1 + 0.01:
        t = (x - x0) / max(1, x1 - x0)
        y = base - amp * sum(a * (0.5 + 0.5 * math.sin(2 * math.pi * fr * t + ph)) for fr, ph, a in f) / sum(a for *_, a in f)
        pts.append((x, y))
        x += paso
    return pts


def _poli(pts, y_fondo, color):
    d = "M" + "L".join(f"{_n(x)} {_n(y)}" for x, y in pts) + f"L{_n(pts[-1][0])} {_n(y_fondo)}L{_n(pts[0][0])} {_n(y_fondo)}Z"
    return f'<path d="{d}" fill="{color}"/>'


def _cipres(x, y, h, color):
    w = h * 0.16
    return f'<path d="M{_n(x)} {_n(y - h)}Q{_n(x + w)} {_n(y - h * 0.4)} {_n(x + w * 0.7)} {_n(y)}H{_n(x - w * 0.7)}Q{_n(x - w)} {_n(y - h * 0.4)} {_n(x)} {_n(y - h)}Z" fill="{color}"/>'
