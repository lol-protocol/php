"""Los fondos de una receta: generado, plantilla del catálogo o la imagen subida."""
from functools import lru_cache

from PIL import Image

from plantillas import CONSTRUCTORES, NOMBRES_ARQUETIPOS, PALETAS
from nucleo.escena import es_uno_a_siete
from nucleo.rutas import del_catalogo

from .subidas import ErrorEditor


@lru_cache(maxsize=1)
def motivos_validos():
    datos = del_catalogo("motivos.yaml")
    return {m["id"] for m in datos["motivos"]}


def fondo_generado(movimiento, paleta, arquetipo, motivo, semilla):
    if paleta not in PALETAS:
        raise ErrorEditor("paleta desconocida")
    if arquetipo not in NOMBRES_ARQUETIPOS:
        raise ErrorEditor("arquetipo desconocido")
    if motivo not in motivos_validos():
        raise ErrorEditor("motivo desconocido")
    return CONSTRUCTORES[movimiento](semilla, paleta, motivo, 0.0, arquetipo, False)


def fondo_de_pieza(pieza, manifiesto):
    e = next((x for x in manifiesto["entradas"] if x["id"] == pieza), None)
    if e is None:
        raise ErrorEditor("plantilla desconocida")
    return CONSTRUCTORES[e["movimiento"]](e["semilla"], e["paleta"], e["motivo"], 0.0, e["arquetipo"], False)


def recorte_imagen(ruta, rec):
    im = Image.open(ruta).convert("RGB")
    x, y, w, h = rec["x"], rec["y"], rec["ancho"], rec["alto"]
    if x + w > im.width or y + h > im.height:
        raise ErrorEditor("el recorte se sale de la imagen")
    if not es_uno_a_siete(w, h):
        raise ErrorEditor("el recorte debe ser 1:7")
    return im.crop((x, y, x + w, y + h))
