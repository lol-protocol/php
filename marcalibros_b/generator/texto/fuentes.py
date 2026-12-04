"""Las fuentes: la latina y las de cada escritura, y qué caracteres tiene cada una."""
from functools import lru_cache
from pathlib import Path

import yaml
from fontTools.ttLib import TTFont


CARPETA_FUENTES = Path(__file__).resolve().parent.parent / "fuentes"


RUTA_FUENTE = CARPETA_FUENTES / "LiberationSerif-Italic.ttf"


RUTA_ESCRITURAS = Path(__file__).resolve().parent.parent.parent / "catalog" / "escrituras.yaml"


UNIDADES = 100  # unidades por em de los contornos guardados


@lru_cache(maxsize=1)
def _fuente():
    f = TTFont(RUTA_FUENTE)
    return f, f.getGlyphSet(), f.getBestCmap(), f["hmtx"], f["head"].unitsPerEm


@lru_cache(maxsize=1)
def escrituras():
    """Registro de catalog/escrituras.yaml: fuentes, idiomas y muestras."""
    return yaml.safe_load(RUTA_ESCRITURAS.read_text(encoding="utf-8"))


def fuente_de_idioma(idioma):
    """Clave de la fuente no latina de un idioma, o None si se escribe con la fuente latina."""
    return escrituras()["idiomas"].get(idioma) if idioma else None


@lru_cache(maxsize=None)
def _extra(fuente):
    """Fuente no latina: (TTFont, glyphset, unidades/em, fuente HarfBuzz, datos del registro)."""
    import uharfbuzz as hb  # solo hace falta para escrituras no latinas

    datos = escrituras()["fuentes"][fuente]
    ruta = CARPETA_FUENTES / datos["archivo"]
    f = TTFont(ruta)
    hbf = hb.Font(hb.Face(hb.Blob.from_file_path(str(ruta))))
    return f, f.getGlyphSet(), f["head"].unitsPerEm, hbf, datos


def soporta(caracter, idioma=None):
    fuente = fuente_de_idioma(idioma)
    if fuente:
        return ord(caracter) in _extra(fuente)[0].getBestCmap()
    return ord(caracter) in _fuente()[2]


def id_glifo(clave):
    """Identificador SVG de un glifo: «g<hex>» para el latín (igual que siempre), «<fuente>-<n>» el resto."""
    return f"g{ord(clave):x}" if isinstance(clave, str) else f"{clave[0]}-{clave[1]}"


def avance(caracter):
    """Avance horizontal del glifo en unidades de 1/100 em."""
    f, _, cmap, hmtx, upm = _fuente()
    return hmtx[cmap[ord(caracter)]][0] * UNIDADES / upm
