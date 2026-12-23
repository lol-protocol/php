"""De las figuras de un motivo (ver motivos/) a un SVG y a una imagen."""
import html

from PIL import Image, ImageDraw

from catalogo import PALETA, RGB
from motivos.trazos import H, W

SUPERSAMPLE = 4           # se rasteriza al cuádruple del tamaño de la vista previa y se reduce
CALIDAD_JPG = 85


def compactar(figuras):
    """Une las figuras vecinas del mismo tipo y color para que el SVG pese menos.

    Solo se unen figuras contiguas, así el orden de apilado no cambia.
    """
    tipos = {"rect": "rects", "circle": "dots", "poly": "polys", "line": "lines", "ring": "rings"}
    grupos = []
    for g in figuras:
        k = g[0]
        if k == "rect":
            item, color, grosor = tuple(g[1:5]), g[5], None
        elif k == "circle":
            item, color, grosor = tuple(g[1:4]), g[4], None
        elif k == "poly":
            item, color, grosor = g[1], g[2], None
        elif k == "line":
            item, color, grosor = g[1], g[2], g[3]
        elif k == "ring":
            item, color, grosor = tuple(g[1:4]), g[4], g[5]
        else:
            raise ValueError(f"figura desconocida: {k}")
        tipo = tipos[k]
        if grupos and grupos[-1][0] == tipo and grupos[-1][2] == color and grupos[-1][3] == grosor:
            grupos[-1][1].append(item)
        else:
            grupos.append((tipo, [item], color, grosor))
    return grupos


def _n(v):
    s = f"{v:.1f}"
    if s.endswith(".0"):
        s = s[:-2]
    return "0" if s == "-0" else s


def _pts(pts):
    return " ".join(f"{_n(x)} {_n(y)}" for x, y in pts)


def _d_circulo(cx, cy, rad):
    return (f"M{_n(cx - rad)} {_n(cy)}a{_n(rad)} {_n(rad)} 0 1 0 {_n(2 * rad)} 0"
            f"a{_n(rad)} {_n(rad)} 0 1 0 {_n(-2 * rad)} 0z")


def _svg_grupo(g):
    tipo, items, color, grosor = g
    col = PALETA[color]
    trazo = (f'fill="none" stroke="{col}" stroke-width="{_n(grosor)}" '
             f'stroke-linecap="round" stroke-linejoin="round"') if grosor else f'fill="{col}"'
    if tipo == "rects":
        d = "".join(f"M{_n(x)} {_n(y)}h{_n(w)}v{_n(h)}h{_n(-w)}z" for x, y, w, h in items)
    elif tipo == "dots" or tipo == "rings":
        d = "".join(_d_circulo(*c) for c in items)
    elif tipo == "polys":
        d = "".join("M" + _pts(p) + "z" for p in items)
    else:  # lines
        d = "".join("M" + _pts(p) for p in items)
    return f'<path {trazo} d="{d}"/>'


def svg_marcalibro(grupos, titulo):
    cuerpo = "\n".join(_svg_grupo(g) for g in grupos)
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}">\n'
            f'<title>{html.escape(titulo)}</title>\n{cuerpo}\n</svg>\n')


def rasterizar(grupos, ancho_final, supersample=SUPERSAMPLE):
    """Dibuja las figuras en una imagen de `ancho_final` px (alto proporcional, 7:1).

    Se dibuja a `supersample` veces el tamaño final y se reduce, para suavizar los bordes.
    """
    s = supersample * ancho_final / W          # escala de dibujo respecto del lienzo de 1400 x 200
    img = Image.new("RGB", (round(W * s), round(H * s)), RGB["papel"])
    d = ImageDraw.Draw(img)
    for tipo, items, color, grosor in grupos:
        col = RGB[color]
        ancho = max(1, int(round(grosor * s))) if grosor else 0
        if tipo == "rects":
            for x, y, w, h in items:
                d.rectangle([x * s, y * s, (x + w) * s - 1, (y + h) * s - 1], fill=col)
        elif tipo == "dots":
            for cx, cy, rad in items:
                d.ellipse([(cx - rad) * s, (cy - rad) * s, (cx + rad) * s, (cy + rad) * s], fill=col)
        elif tipo == "rings":
            for cx, cy, rad in items:
                # En SVG el trazo se centra sobre el radio; PIL lo dibuja hacia adentro del borde exterior.
                ro = rad + grosor / 2
                d.ellipse([(cx - ro) * s, (cy - ro) * s, (cx + ro) * s, (cy + ro) * s],
                          outline=col, width=ancho)
        elif tipo == "polys":
            for pts in items:
                d.polygon([(x * s, y * s) for x, y in pts], fill=col)
        else:  # lines
            for pts in items:
                d.line([(x * s, y * s) for x, y in pts], fill=col, width=ancho, joint="curve")
                for x, y in (pts[0], pts[-1]):   # extremos redondeados, como en el SVG
                    rr = grosor * s / 2
                    d.ellipse([x * s - rr, y * s - rr, x * s + rr, y * s + rr], fill=col)
    return img.resize((ancho_final, round(ancho_final * H / W)), Image.Resampling.LANCZOS)
