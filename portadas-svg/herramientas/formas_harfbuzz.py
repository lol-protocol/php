"""Las palabras ya compuestas por HarfBuzz (árabe, devanagari, hebreo…), para `glifos-extra.py --formas`."""

import io

from fontTools.ttLib import TTFont

from comun import UNIDADES, contorno_svg


def formas(fuente: TTFont, palabras: list[str]) -> tuple[dict[str, list], list[str]]:
    """Cada palabra compuesta con HarfBuzz: [avance, derecha_a_izquierda, [[x, y, contorno], ...]], en milésimas de em.

    HarfBuzz no lee woff2: la fuente se pasa antes a un TrueType/OpenType normal. Las letras salen en el orden en que
    se ven de izquierda a derecha (HarfBuzz ya invierte las de derecha a izquierda).
    """
    import uharfbuzz as hb

    sin_empaquetar = io.BytesIO()
    copia = TTFont(io.BytesIO(_guardar(fuente)), recalcTimestamp=False)
    copia.flavor = None
    copia.save(sin_empaquetar)
    cara = hb.Face(hb.Blob(sin_empaquetar.getvalue()))
    letra = hb.Font(cara)
    por_em = fuente["head"].unitsPerEm
    escala = UNIDADES / por_em
    glifos = fuente.getGlyphSet()
    orden = fuente.getGlyphOrder()

    resultado: dict[str, list] = {}
    sin_forma = []
    for palabra in palabras:
        texto = hb.Buffer()
        texto.add_str(palabra)
        texto.guess_segment_properties()
        hb.shape(letra, texto, {"kern": True, "liga": True, "ccmp": True, "locl": True})
        x = 0
        piezas = []
        for info, pos in zip(texto.glyph_infos, texto.glyph_positions):
            if info.codepoint == 0:  # el glifo «.notdef»: la fuente no tiene la letra
                sin_forma.append(palabra)
                break
            contorno = contorno_svg(glifos, orden[info.codepoint], escala)
            if contorno:
                piezas.append([round((x + pos.x_offset) * escala), round(-pos.y_offset * escala), contorno])
            x += pos.x_advance
        else:
            resultado[palabra] = [round(x * escala), 1 if texto.direction == "rtl" else 0, piezas]
    return resultado, sin_forma


def _guardar(fuente: TTFont) -> bytes:
    """La fuente en memoria, para volver a abrirla sin tocar la original."""
    memoria = io.BytesIO()
    fuente.save(memoria)
    return memoria.getvalue()
