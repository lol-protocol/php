"""Estados vacíos, cabeceras y previews sociales."""
from nucleo.color import mezclar as _mezcla

from .colores import ACENTO, PAPEL, TINTA
from .logos import libro, paisaje, tira
from .svg import documento_svg, numero_svg, texto_svg


def linea_de_suelo(color):
    return f'<path d="M30 292H450" stroke="{color}" stroke-width="3" stroke-linecap="round"/>'


def caja_punteada(x, y, w, color):
    return (f'<rect x="{x}" y="{y}" width="{w}" height="{w * 7}" rx="{numero_svg(w * 0.16)}" fill="none" stroke="{color}" '
            f'stroke-width="2.5" stroke-dasharray="7 7" stroke-linecap="round"/>')


def estado(nombre):
    t, ts = TINTA, _mezcla(TINTA, PAPEL, 0.55)
    fondo = f'<rect width="480" height="320" fill="{PAPEL}"/>'
    if nombre == "biblioteca-vacia":
        c = caja_punteada(126, 82, 30, ts) + caja_punteada(225, 82, 30, ts) + caja_punteada(324, 82, 30, ts)
        c += (f'<circle cx="240" cy="122" r="8" fill="{ACENTO}"/>' + linea_de_suelo(t))
        tit = "Biblioteca vacía"
    elif nombre == "sin-resultados":
        c = tira("a", 96, 82, 30, "atardecer") + tira("b", 142, 82, 30, "noche", 3)
        c += (f'<circle cx="290" cy="150" r="52" fill="{PAPEL}" fill-opacity=".85" stroke="{t}" stroke-width="7"/>'
              f'<path d="M327 187L392 252" stroke="{t}" stroke-width="12" stroke-linecap="round"/>'
              f'<path d="M270 152h40" stroke="{ACENTO}" stroke-width="6" stroke-linecap="round"/>' + linea_de_suelo(t))
        tit = "Sin resultados"
    elif nombre == "sin-conexion":
        c = (f'<g transform="translate(0 -10)">{tira("a", 222, 50, 36, "niebla", 5)}</g>'
             f'<rect x="212" y="146" width="56" height="22" fill="{PAPEL}"/>'
             f'<path d="M206 150l16 10-16 10 16 10" fill="none" stroke="{ACENTO}" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>'
             f'<path d="M274 150l-16 10 16 10-16 10" fill="none" stroke="{ACENTO}" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>'
             + linea_de_suelo(t))
        tit = "Sin conexión"
    else:  # sin-marcas
        c = (libro("l", 130, 30, 220) + caja_punteada(380, 138, 22, ts) + linea_de_suelo(t))
        tit = "Sin marcas en este texto"
    return documento_svg(480, 320, fondo + c, tit)


CABECERAS = {"inicio": ("atardecer", 1), "biblioteca": ("esmeralda", 2), "lector": ("noche", 3), "editor": ("amanecer", 4)}


def cabecera(nombre):
    pal, sem = CABECERAS[nombre]
    escena = paisaje("h", 0, 0, 1920, 1080, pal, sem, sol_rel=(0.16, 0.3), arboles=5)
    # la tira vuelve a aparecer a la derecha, a modo de marcalibros sobre el paisaje
    escena += tira("t", 1560, 180, 128, pal, sem + 10, borde=PAPEL)
    return documento_svg(1920, 1080, escena, f"Cabecera {nombre}")


PREVIEWS = {
    "marcalibros": ("Marcalibros", "Marcadores de lectura con paisaje propio", "atardecer", "tira"),
    "plataforma-pos": ("Plataforma POS", "Etiqueta textos y lee con tus marcas", "noche", "libro"),
    "lector": ("Tu lugar en cada libro", "Lector de Plataforma POS con Marcalibros", "esmeralda", "tira"),
}


def preview(nombre):
    titulo, sub, pal, simbolo = PREVIEWS[nombre]
    escena = paisaje("v", 0, 0, 1200, 630, pal, 20 + len(nombre), sol_rel=(0.86, 0.25), arboles=4)
    panel = f'<rect x="60" y="150" width="760" height="330" rx="22" fill="{PAPEL}" fill-opacity=".94"/>'
    if simbolo == "tira":
        sim = tira("s", 96, 176, 40, pal, 9)
        x_txt = 176
    else:
        sim = libro("s", 92, 176, 124, pal="noche")
        x_txt = 244
    cuerpo = texto_svg(titulo, x_txt, 295, 66 if len(titulo) < 16 else 52, TINTA)
    cuerpo += texto_svg(sub, x_txt + 2, 355, 24, _mezcla(TINTA, PAPEL, 0.3))
    cuerpo += f'<rect x="{x_txt + 2}" y="392" width="90" height="6" rx="3" fill="{ACENTO}"/>'
    return documento_svg(1200, 630, escena + panel + sim + cuerpo, titulo)
