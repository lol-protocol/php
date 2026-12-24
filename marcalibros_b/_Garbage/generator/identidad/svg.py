"""De identidad/svg.py: dos funciones, con los parámetros que nadie usaba."""
import texto as tx

from identidad.svg import numero_svg


def documento_svg(w, h, cuerpo, titulo, vb=None):
    """@deprecated desde diciembre de 2026: nadie pasaba `vb`, así que identidad/svg.py quedó sin él. Se conserva como referencia."""
    vb = vb or f"0 0 {w} {h}"
    return (f'<svg xmlns="http://www.w3.org/2000/svg" width="{w}" height="{h}" viewBox="{vb}" role="img">'
            f'<title>{titulo}</title>{cuerpo}</svg>\n')


def texto_svg(txt, x, y, tam, color, ancla="start"):
    """@deprecated desde diciembre de 2026: nadie pasaba `ancla`, así que identidad/svg.py quedó sin él. Se conserva como referencia."""
    ancho = tx.ancho_de_linea(txt, tam)
    x0 = x - (ancho if ancla == "end" else ancho / 2 if ancla == "middle" else 0)
    k, cur, partes = tam / tx.UNIDADES, 0, []
    for c in txt:
        if c != " ":
            partes.append(f'<path transform="translate({numero_svg(cur)} 0)" d="{tx.trazo(c)}"/>')
        cur += tx.avance(c)
    return (f'<g transform="translate({numero_svg(x0)} {numero_svg(y)}) scale({k:.4f})" fill="{color}" fill-rule="evenodd">'
            + "".join(partes) + "</g>")
