"""Lo que comparten los módulos de pruebas: imports, constantes y ayudantes."""
# flake8: noqa: F401  (los imports los usan los test_*.py con `from .apoyo import *`)
import copy
import csv
import datetime
import functools
import io
import json
import math
import pathlib
import re
import subprocess
import sys
import tempfile
import unittest
from xml.etree import ElementTree
import generar
import zodiaco
from generar_validar_base import _dias_del_anio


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


def cargar_anio_nuevo():
    """anio-nuevo-lunar.json tal cual está en el disco, sin convertir las fechas."""
    return json.loads(zodiaco.ANIO_NUEVO.read_text(encoding="utf-8"))


def signo_con_id(ident, datos=None):
    """El signo `ident` de `datos`, o de signos.json si no se pasan."""
    return next(s for s in (datos or cargar_datos())["signos"] if s["id"] == ident)


def signos_de(tipo, datos=None):
    """Los signos de un tipo («occidental» o «chino»), en su orden."""
    return [s for s in (datos or cargar_datos())["signos"] if s["tipo"] == tipo]


@functools.lru_cache(maxsize=1)
def esperados():
    """{ruta: texto} de lo generado, calculado una sola vez para todas las pruebas: no lo modifiques."""
    return generar.esperados(cargar_datos())


def datos_de_la_galeria(html):
    """El objeto DATOS que lleva dentro galeria.html."""
    return json.loads(re.search(r"const DATOS = (.*);\n", html).group(1).replace("<\\/", "</"))


textos_de = generar.textos_de  # la lista de textos traducidos vive en el generador: la usan las pruebas y revision/


def dias_del_anio_bisiesto():
    return _dias_del_anio(2024)


def dias_en_anio_normal_y_bisiesto():
    """Los 365 días de 2025, cada uno con el mismo día de 2024: [(normal, bisiesto), ...]."""
    return [(dia, dia.replace(year=2024)) for dia in _dias_del_anio(2025)]


class PruebasDeUnValidador(unittest.TestCase):
    """Base de las pruebas que estropean unos datos: cada clase dice en validar() qué validador los revisa."""

    def validar(self):
        raise NotImplementedError

    def assertDetecta(self, texto, msg=None):
        """Que alguno de los avisos contenga `texto`; si no, el fallo enseña los avisos que sí salieron."""
        errores = self.validar()
        self.assertTrue(any(texto in e for e in errores), f"{texto!r} no está en {errores}" + (f" ({msg})" if msg is not None else ""))


# SHA-256 de "aries:fondo:0", ":1" y ":2", primeros 8 bytes / 2**64 (calculado aparte con sha256sum).
PRIMEROS_NUMEROS = [0.255966, 0.36027, 0.556261]
