"""Lo que comparten las herramientas de esta carpeta: la raíz del proyecto, la unidad de medida de las letras y cómo se
pasa un glifo a un trazado SVG. No es una herramienta: la importan `preparar-fuentes.py`, `glifos-extra.py` y `kerning.py`."""

import json
from pathlib import Path

from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen

RAIZ = Path(__file__).resolve().parent.parent
# Dónde está cada cosa (ver `src/Apoyo/Rutas.php`, que lleva la misma distribución).
CATALOGOS = RAIZ / "datos" / "catalogos"
TABLAS = RAIZ / "datos" / "tablas"
FUENTES_WOFF2 = RAIZ / "fuentes" / "woff2"
FUENTES_CONTORNOS = RAIZ / "fuentes" / "contornos"
# Las medidas de las letras van en milésimas de em.
UNIDADES = 1000


def contorno_svg(glifos, nombre: str, escala: float) -> str:
    """El contorno del glifo `nombre` como trazado SVG, con la y hacia abajo y la línea base en 0.

    Los números van redondeados a enteros: a 20 mm de tamaño de letra, una milésima son 0,02 mm.
    """
    lapiz = SVGPathPen(glifos, ntos=lambda v: str(round(v)))
    glifos[nombre].draw(TransformPen(lapiz, (escala, 0, 0, -escala, 0, 0)))
    return lapiz.getCommands()


def anchos() -> dict:
    """El contenido de `datos/tablas/anchos.json`: el ancho de cada letra de cada cara."""
    return json.loads((TABLAS / "anchos.json").read_text(encoding="utf-8"))
