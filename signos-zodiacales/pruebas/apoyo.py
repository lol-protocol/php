"""Lo que comparten los módulos de pruebas: imports, constantes y ayudantes."""
import copy  # noqa: F401  (las usan los test_*.py con `from .apoyo import *`)
import csv  # noqa: F401  (las usan los test_*.py con `from .apoyo import *`)
import datetime  # noqa: F401  (las usan los test_*.py con `from .apoyo import *`)
import functools
import io  # noqa: F401  (las usan los test_*.py con `from .apoyo import *`)
import json  # noqa: F401  (las usan los test_*.py con `from .apoyo import *`)
import pathlib  # noqa: F401  (las usan los test_*.py con `from .apoyo import *`)
import re  # noqa: F401  (las usan los test_*.py con `from .apoyo import *`)
import subprocess  # noqa: F401  (las usan los test_*.py con `from .apoyo import *`)
import sys  # noqa: F401  (las usan los test_*.py con `from .apoyo import *`)
import tempfile  # noqa: F401  (las usan los test_*.py con `from .apoyo import *`)
import unittest  # noqa: F401  (las usan los test_*.py con `from .apoyo import *`)
from xml.etree import ElementTree  # noqa: F401  (las usan los test_*.py con `from .apoyo import *`)
import generar  # noqa: F401  (las usan los test_*.py con `from .apoyo import *`)
import zodiaco  # noqa: F401  (las usan los test_*.py con `from .apoyo import *`)


SVG_NS = "{http://www.w3.org/2000/svg}"


# Rango de caracteres que tiene que aparecer en los textos de cada idioma de otro alfabeto.
ALFABETOS = {
    "ru": r"[Ѐ-ӿ]", "uk": r"[Ѐ-ӿ]", "el": r"[Ͱ-Ͽἀ-῿]",
    "ar": r"[؀-ۿ]", "fa": r"[؀-ۿ]", "ur": r"[؀-ۿ]",
    "he": r"[֐-׿]", "hi": r"[ऀ-ॿ]", "bn": r"[ঀ-৿]",
    "th": r"[฀-๿]", "ko": r"[가-힯]", "ja": r"[぀-ヿ一-鿿]",
    "zh": r"[一-鿿]",
}


# Lo que no puede aparecer en un idioma de alfabeto latino (texto pegado en la columna equivocada).
NO_LATINO = r"[Ͱ-ϿЀ-ӿ֐-׿؀-ۿऀ-৿฀-๿぀-ヿ一-鿿가-힯]"


def cargar_datos():
    with generar.DATOS.open(encoding="utf-8") as f:
        return json.load(f)


@functools.lru_cache(maxsize=1)
def esperados():
    """{ruta: texto} de lo generado, calculado una sola vez para todas las pruebas: no lo modifiques."""
    return generar.esperados(cargar_datos())


def datos_de_la_galeria(html):
    """El objeto DATOS que lleva dentro galeria.html."""
    return json.loads(re.search(r"const DATOS = (.*);\n", html).group(1).replace("<\\/", "</"))


textos_de = generar.textos_de  # la lista de textos traducidos vive en el generador: la usan las pruebas y revision/


def dias_del_anio_bisiesto():
    dia = datetime.date(2024, 1, 1)
    while dia.year == 2024:
        yield dia
        dia += datetime.timedelta(days=1)


# SHA-256 de "aries:fondo:0", ":1" y ":2", primeros 8 bytes / 2**64 (calculado aparte con sha256sum).
PRIMEROS_NUMEROS = [0.255966, 0.36027, 0.556261]
