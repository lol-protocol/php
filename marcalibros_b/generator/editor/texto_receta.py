"""El texto de una receta: que se pueda escribir, que quepa en la franja y que se lea sobre su fondo."""
import unicodedata

from PIL import Image

import texto as tx
from qa import MIN_CONTRASTE_TEXTO, OPACIDADES_VELO, color_contrario, contraste_texto, mejor_texto

from .subidas import ErrorEditor


def componer_texto(texto, franja):
    """Los bloques de glifos de {"frase", "autor"} dentro de la franja. ErrorEditor si algún carácter no está en la
    fuente (un emoji), si una palabra es más ancha que la franja o si la frase no cabe de alto."""
    frase, autor = (unicodedata.normalize("NFC", texto.get(c, "")).strip() for c in ("frase", "autor"))
    if not frase:
        raise ErrorEditor("la frase está vacía")
    faltan = sorted({c for c in frase + autor if not c.isspace() and not tx.soporta(c)})
    if faltan:
        raise ErrorEditor("la fuente no tiene estos caracteres: " + " ".join(faltan))
    x0, y0, x1, y1 = franja
    bloques, alto = tx.componer(frase, autor, franja)
    if alto > y1 - y0:
        raise ErrorEditor("la frase es demasiado larga para el marcalibros")
    if min(x for b in bloques for _, x, _ in b["glifos"]) < x0:  # las líneas van centradas: si una se sale, es por los dos lados
        raise ErrorEditor("hay una palabra demasiado larga para el ancho del marcalibros")
    return bloques


def con_velo(caja, tono, opacidad):
    """La imagen `caja` con el velo que va detrás de un texto de ese tono."""
    return Image.blend(caja, Image.new("RGB", caja.size, color_contrario(tono)), opacidad)


def tono_legible(caja, pedido):
    """(tono, contraste, velo) que llega a 4,5:1 sobre `caja`. Prueba primero el tono pedido (o el mejor),
    sin velo y luego con velo del color contrario; después el otro tono. Si nada llega, error:
    nunca se pinta un texto ilegible."""
    orden = [pedido] if pedido else []
    orden += [t for t in (mejor_texto(caja)[0], "claro", "oscuro") if t not in orden]
    for tono in orden:
        for op in (0.0, *OPACIDADES_VELO):
            r = contraste_texto(con_velo(caja, tono, op) if op else caja, tono)
            if r >= MIN_CONTRASTE_TEXTO:
                return tono, r, op
    raise ErrorEditor("el texto no se puede leer sobre esta imagen; prueba con otra o sin texto")
