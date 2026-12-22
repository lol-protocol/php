"""Lo que comparten las pruebas de las herramientas: cargar un script con guion en el nombre y armar una fuente mínima."""

import importlib.util
import sys
from pathlib import Path

from fontTools.fontBuilder import FontBuilder
from fontTools.pens.ttGlyphPen import TTGlyphPen

HERRAMIENTAS = Path(__file__).resolve().parent.parent
# Los scripts importan `comun`, que está a su lado.
sys.path.insert(0, str(HERRAMIENTAS))


def cargar(nombre: str):
    """Importa un script cuyo nombre lleva guion, como preparar-fuentes.py."""
    spec = importlib.util.spec_from_file_location(nombre.replace("-", "_"), HERRAMIENTAS / f"{nombre}.py")
    modulo = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(modulo)
    return modulo


def fuente_minima():
    """Una fuente de 1000 unidades con .notdef, «A» (avance 600) y «B» (avance 700), ambas cuadrados."""
    orden = [".notdef", "A", "B"]
    constructor = FontBuilder(1000, isTTF=True)
    constructor.setupGlyphOrder(orden)
    constructor.setupCharacterMap({0x41: "A", 0x42: "B"})
    glifos = {}
    for nombre, lado in [(".notdef", 400), ("A", 500), ("B", 600)]:
        lapiz = TTGlyphPen(None)
        lapiz.moveTo((50, 0))
        lapiz.lineTo((50, lado))
        lapiz.lineTo((50 + lado, lado))
        lapiz.lineTo((50 + lado, 0))
        lapiz.closePath()
        glifos[nombre] = lapiz.glyph()
    constructor.setupGlyf(glifos)
    constructor.setupHorizontalMetrics({".notdef": (500, 50), "A": (600, 50), "B": (700, 50)})
    constructor.setupHorizontalHeader(ascent=800, descent=-200)
    constructor.setupNameTable({"familyName": "Prueba", "styleName": "Regular"})
    constructor.setupOS2()
    constructor.setupPost()
    return constructor.font
