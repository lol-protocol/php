"""Lo que comparten las pruebas del generador: la taxonomía, los hashes de referencia y la generación en memoria."""
import functools
import hashlib
import json
from pathlib import Path

import yaml

from construccion.asignacion import cargar_animos, recorrer
from construccion.seleccion import elegir_pieza
from plantillas import NOMBRES_ARQUETIPOS
from nucleo.render_svg import a_svg


from nucleo.rutas import RAIZ  # noqa: E402, F401


REFERENCIA = RAIZ / "tests" / "catalogo" / "hashes_referencia.json"


MOTIVOS = yaml.safe_load((RAIZ / "catalog" / "motivos.yaml").read_text(encoding="utf-8"))


ANIMOS = cargar_animos()


ESCENAS = set(NOMBRES_ARQUETIPOS)


CONFIG = yaml.safe_load((RAIZ / "catalog" / "taxonomia.yaml").read_text(encoding="utf-8"))


@functools.lru_cache(maxsize=None)
def _piezas():
    """Reproduce la generación completa en memoria, con la misma lógica que el build."""
    huellas, salida = {}, {}
    for mov, autor, v in recorrer(CONFIG):
        previas = {k: h for k, h in huellas.items() if k.startswith(mov["id"] + "-")}
        entrada, esc, h, _, problema = elegir_pieza(CONFIG, mov, autor, v, ANIMOS, previas)
        assert problema is None, f"{entrada['id']}: {problema}"
        huellas[entrada["id"]] = h
        salida[entrada["id"]] = (entrada, esc)
    return salida, huellas


def _hash_pieza(entrada, esc):
    if entrada["formato"] == "svg":
        return hashlib.sha256(a_svg(esc).encode("utf-8")).hexdigest()
    # JPG: la geometría de la escena (primitivas, semilla y grano), no los píxeles ni el códec: no dependen de Pillow
    return hashlib.sha256(json.dumps([esc.semilla, esc.grano, esc.primitivas], sort_keys=True).encode("utf-8")).hexdigest()
