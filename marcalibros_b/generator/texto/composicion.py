"""Componer la frase: partir en líneas, centrar y colocar cada glifo (con HarfBuzz en las escrituras no latinas)."""
from functools import lru_cache

from .fuentes import UNIDADES, avance, escrituras, fuente_de_idioma, fuente_no_latina
from .glifos import trazo


@lru_cache(maxsize=4096)
def componer_linea(texto, fuente):
    """Una línea de una escritura no latina, ya compuesta por HarfBuzz: ([(clave, dx, dy)], ancho)
    en unidades de 1/100 em; dx es la posición desde el borde izquierdo de la línea y dy el
    desplazamiento vertical (y hacia abajo). Los glifos vienen en orden visual (izquierda a derecha)."""
    import uharfbuzz as hb

    f, _, upm, hbf, datos = fuente_no_latina(fuente)
    buf = hb.Buffer()
    buf.add_str(texto)
    buf.direction = "rtl" if datos["sentido"] == "rtl" else "ltr"
    buf.guess_segment_properties()
    hb.shape(hbf, buf, {})
    k = UNIDADES / upm
    x, glifos = 0.0, []
    for info, pos in zip(buf.glyph_infos, buf.glyph_positions):
        clave = (fuente, info.codepoint)
        if trazo(clave):  # los espacios no dibujan nada
            glifos.append((clave, round((x + pos.x_offset) * k, 2), round(-pos.y_offset * k, 2)))
        x += pos.x_advance
    return tuple(glifos), x * k


def ancho_de_linea(texto, tam, fuente=None):
    if fuente:
        return componer_linea(texto, fuente)[1] * tam / UNIDADES
    return sum(avance(c) for c in texto) * tam / UNIDADES


NO_ABRE_LINEA = "。、，．」』）〕】！？；：,.;:!?)»”"  # signos que no pueden quedar al principio de una línea CJK


def partir_en_lineas(texto, tam, ancho, fuente=None):
    """Reparte el texto en líneas sin pasar de `ancho` px: por palabras, o por caracteres en CJK."""
    por_caracter = bool(fuente) and escrituras()["fuentes"][fuente]["corte"] == "caracter"
    piezas = list(texto.replace(" ", "")) if por_caracter else texto.split()
    union = "" if por_caracter else " "
    lineas, actual = [], ""
    for pieza in piezas:
        prueba = (actual + union + pieza).strip() if union else actual + pieza
        if actual and ancho_de_linea(prueba, tam, fuente) > ancho and not (por_caracter and pieza in NO_ABRE_LINEA):
            lineas.append(actual)
            actual = pieza
        else:
            actual = prueba
    if actual:
        lineas.append(actual)
    return lineas


def glifos_de_linea(linea, t, x0, ancho_caja, y, fuente):
    """Glifos de una línea centrada: [(clave, x, y_linea_base)] y su ancho en px."""
    ancho = ancho_de_linea(linea, t, fuente)
    x = x0 + (ancho_caja - ancho) / 2
    if fuente:
        k = t / UNIDADES
        return [(c, round(x + dx * k, 1), round(y + dy * k, 1)) for c, dx, dy in componer_linea(linea, fuente)[0]]
    glifos = []
    for c in linea:
        if c != " ":
            glifos.append((c, round(x, 1), round(y, 1)))
        x += avance(c) * t / UNIDADES
    return glifos


def componer(frase, autor, caja, tam=None, tam_autor=11.0, interlineado=1.32, idioma=None):
    """Compone la frase centrada y, debajo, «— Autor» más pequeño, dentro de la caja
    (x0, y0, x1, y1). Devuelve (bloques, alto_usado); cada bloque es
    {"tam", "glifos": [(clave, x, y_linea_base)]} con coordenadas en px. Si el `idioma` usa una
    escritura no latina, la frase se compone con su fuente; la autoría va siempre en la latina."""
    x0, y0, x1, y1 = caja
    ancho = x1 - x0 - 20
    fuente = fuente_de_idioma(idioma)
    if tam is None:  # tamaño por defecto: el de la escritura si lo declara, o 15 px
        tam = float(escrituras()["fuentes"][fuente].get("tam", 15.0)) if fuente else 15.0
    bloques = []
    lineas = partir_en_lineas(frase, tam, ancho, fuente)
    autores = partir_en_lineas("— " + autor, tam_autor, ancho) if autor else []  # sin autoría: solo la frase
    alto = len(lineas) * tam * interlineado + (10 + len(autores) * tam_autor * interlineado if autores else 0)
    y = y0 + ((y1 - y0) - alto) / 2 + tam
    for grupo, t, fte in ((lineas, tam, fuente), (autores, tam_autor, None)):
        if not grupo:
            continue
        glifos = []
        for linea in grupo:
            glifos += glifos_de_linea(linea, t, x0, x1 - x0, y, fte)
            y += t * interlineado
        bloques.append({"tam": t, "glifos": glifos})
        y += 10  # hueco entre la frase y la autoría
    return bloques, alto
