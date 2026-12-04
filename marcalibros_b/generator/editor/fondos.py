"""Los fondos de una receta: generado, plantilla del catálogo o la imagen subida."""
from functools import lru_cache
from pathlib import Path

import yaml
from PIL import Image

from plantillas import CONSTRUCTORES, NOMBRES_ARQUETIPOS, PALETAS

from .subidas import ErrorEditor


RAIZ = Path(__file__).resolve().parent.parent.parent


@lru_cache(maxsize=1)
def _motivos_validos():
    datos = yaml.safe_load((RAIZ / "catalog" / "motivos.yaml").read_text(encoding="utf-8"))
    return {m["id"] for m in datos["motivos"]}


def _fondo_generado(movimiento, paleta, arquetipo, motivo, semilla):
    if paleta not in PALETAS:
        raise ErrorEditor("paleta desconocida")
    if arquetipo not in NOMBRES_ARQUETIPOS:
        raise ErrorEditor("arquetipo desconocido")
    if motivo not in _motivos_validos():
        raise ErrorEditor("motivo desconocido")
    return CONSTRUCTORES[movimiento](semilla, paleta, motivo, 0.0, arquetipo, False)


def _fondo_de_pieza(pieza, manifiesto):
    e = next((x for x in manifiesto["entradas"] if x["id"] == pieza), None)
    if e is None:
        raise ErrorEditor("plantilla desconocida")
    return CONSTRUCTORES[e["movimiento"]](e["semilla"], e["paleta"], e["motivo"], 0.0, e["arquetipo"], False)


def _recorte_imagen(ruta, rec):
    im = Image.open(ruta).convert("RGB")
    x, y, w, h = rec["x"], rec["y"], rec["ancho"], rec["alto"]
    if x + w > im.width or y + h > im.height:
        raise ErrorEditor("el recorte se sale de la imagen")
    if abs(h - 7 * w) > 1:
        raise ErrorEditor("el recorte debe ser 1:7")
    return im.crop((x, y, x + w, y + h))
