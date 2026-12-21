"""Los logos: símbolo, horizontal y el paisaje de la marca."""
import random

from nucleo.color import mezclar as _mezcla
from plantillas import PALETAS

from .colores import PAPEL, TINTA
from .svg import (
    cipres_svg,
    colinas_svg,
    documento_svg,
    numero_svg,
    poligono_cerrado,
    texto_svg,
)


def paisaje(ident, x, y, w, h, pal, semilla, redondeo=0, sol_rel=(0.7, 0.28), arboles=1):
    """Paisaje mínimo (cielo, sol, dos capas de colinas y árboles) en el rectángulo dado."""
    rng = random.Random(semilla)
    p = PALETAS[pal]
    ref = min(w, h)
    cielo = (f'<linearGradient id="{ident}-c" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{p["cielo_alto"]}"/>'
             f'<stop offset="1" stop-color="{p["cielo_bajo"]}"/></linearGradient>'
             f'<clipPath id="{ident}-k"><rect x="{numero_svg(x)}" y="{numero_svg(y)}" width="{numero_svg(w)}" height="{numero_svg(h)}" rx="{numero_svg(redondeo)}"/></clipPath>')
    cuerpo = [f'<defs>{cielo}</defs><g clip-path="url(#{ident}-k)">',
              f'<rect x="{numero_svg(x)}" y="{numero_svg(y)}" width="{numero_svg(w)}" height="{numero_svg(h)}" fill="url(#{ident}-c)"/>',
              f'<circle cx="{numero_svg(x + w * sol_rel[0])}" cy="{numero_svg(y + h * sol_rel[1])}" r="{numero_svg(ref * 0.14 if w < h else h * 0.09)}" fill="{p["sol"]}"/>']
    lejos = colinas_svg(rng, x, x + w, y + h * 0.66, h * 0.16, p["lejos"], paso=max(4, w / 24))
    cerca = colinas_svg(rng, x, x + w, y + h * 0.84, h * 0.12, p["cerca"], paso=max(4, w / 24))
    cuerpo.append(poligono_cerrado(lejos, y + h, p["lejos"]))
    for k in range(arboles):
        px = x + w * (0.2 + 0.5 * (k + rng.random() * 0.3) / max(1, arboles))
        py = min(cerca, key=lambda q: abs(q[0] - px))[1] + 2
        cuerpo.append(cipres_svg(px, py, h * 0.13, p["figura"]))
    cuerpo.append(poligono_cerrado(cerca, y + h, p["cerca"]))
    cuerpo.append("</g>")
    return "".join(cuerpo)


def tira(ident, x, y, ancho, pal, semilla=7, borde=None):
    """Símbolo de Marcalibros: tira 1:7 con paisaje."""
    h = ancho * 7
    s = paisaje(ident, x, y, ancho, h, pal, semilla, redondeo=ancho * 0.16, sol_rel=(0.68, 0.2), arboles=2)
    if borde:
        s += (f'<rect x="{numero_svg(x)}" y="{numero_svg(y)}" width="{numero_svg(ancho)}" height="{numero_svg(h)}" rx="{numero_svg(ancho * 0.16)}" '
              f'fill="none" stroke="{borde}" stroke-width="{numero_svg(max(1, ancho * 0.05))}"/>')
    return s


def libro(ident, x, y, w, pal="atardecer", tinta=TINTA, papel=PAPEL):
    """Símbolo de Plataforma POS: libro abierto con la tira como cinta del lomo. Caja w × 1.17w."""
    k = w / 240
    g = [f'<g transform="translate({numero_svg(x)} {numero_svg(y)}) scale({k:.4f})">',
         f'<path d="M120 66Q66 40 10 54V186Q66 172 120 198Q174 172 230 186V54Q174 40 120 66Z" fill="{tinta}"/>',
         f'<path d="M120 74Q70 52 22 64V176Q70 164 120 188Q170 164 218 176V64Q170 52 120 74Z" fill="{papel}"/>']
    for dy in (92, 112, 132):
        g.append(f'<path d="M36 {dy - 10}Q70 {dy - 16} 100 {dy - 3}M140 {dy - 3}Q170 {dy - 16} 204 {dy - 10}" stroke="{tinta}" stroke-opacity=".35" stroke-width="3" fill="none" stroke-linecap="round"/>')
    g.append(tira(ident, 104, 70, 32, pal, 11, borde=papel))
    g.append("</g>")
    return "".join(g)


def etiqueta(x, y, w, color, ojal):
    k = w / 24
    return (f'<g transform="translate({numero_svg(x)} {numero_svg(y)}) scale({k:.4f})"><path d="M3 12V4h8l10 10-8 8z" fill="{color}"/>'
            f'<circle cx="7.5" cy="8.5" r="1.4" fill="{ojal}"/></g>')


def logo_simbolo_marcalibros():
    return documento_svg(40, 280, tira("m", 0, 0, 40, "atardecer"), "Marcalibros")


def logo_simbolo_plataforma():
    return documento_svg(240, 280, libro("p", 0, 0, 240), "Plataforma POS")


def logo_horizontal(variante, claro=True):
    tinta, papel = (TINTA, PAPEL) if claro else (PAPEL, TINTA)
    fondo = f'<rect width="760" height="200" fill="{papel}"/>' if claro else f'<rect width="760" height="200" fill="{papel}"/>'
    if variante == "marcalibros":
        sim = tira("m", 50, 9, 26, "atardecer")
        cuerpo = (texto_svg("Marcalibros", 130, 112, 78, tinta) + texto_svg("de Plataforma POS", 134, 156, 32, _mezcla(tinta, papel, 0.35)))
        titulo = "Marcalibros, de Plataforma POS"
    else:
        sim = libro("p", 20, 12, 132, tinta=tinta, papel=papel)
        cuerpo = (texto_svg("Plataforma POS", 180, 106, 66, tinta) + texto_svg("con Marcalibros", 184, 156, 32, _mezcla(tinta, papel, 0.35)))
        titulo = "Plataforma POS con Marcalibros"
    return documento_svg(760, 200, fondo + sim + cuerpo, titulo)
