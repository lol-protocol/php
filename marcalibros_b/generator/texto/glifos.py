"""Los glifos como vectores: su trazo SVG y sus contornos poligonales."""
from functools import lru_cache

from fontTools.pens.basePen import BasePen
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen

from .fuentes import UNIDADES, fuente_latina, fuente_no_latina


class Aplanador(BasePen):
    """Convierte un glifo en contornos poligonales (curvas aplanadas en 6 tramos)."""

    def __init__(self, glyph_set):
        super().__init__(glyph_set)
        self.contornos, self._actual = [], None

    def _moveTo(self, p):
        self._actual = [p]

    def _lineTo(self, p):
        self._actual.append(p)

    def _curveToOne(self, p1, p2, p3):
        p0 = self._actual[-1]
        for k in range(1, 7):
            t = k / 6
            a, b, c, d = (1 - t) ** 3, 3 * (1 - t) ** 2 * t, 3 * (1 - t) * t * t, t ** 3
            self._actual.append((a * p0[0] + b * p1[0] + c * p2[0] + d * p3[0], a * p0[1] + b * p1[1] + c * p2[1] + d * p3[1]))

    def _qCurveToOne(self, p1, p2):
        p0 = self._actual[-1]
        for k in range(1, 7):
            t = k / 6
            a, b, c = (1 - t) ** 2, 2 * (1 - t) * t, t * t
            self._actual.append((a * p0[0] + b * p1[0] + c * p2[0], a * p0[1] + b * p1[1] + c * p2[1]))

    def _closePath(self):
        if self._actual:
            self.contornos.append(self._actual)
        self._actual = None

    _endPath = _closePath


def datos_de_glifo(clave):
    """(glyphset, nombre del glifo, unidades/em) de una clave."""
    if isinstance(clave, str):
        _, gs, cmap, _, upm = fuente_latina()
        return gs, cmap[ord(clave)], upm
    f, gs, upm, _, _ = fuente_no_latina(clave[0])
    return gs, f.getGlyphName(clave[1]), upm


def _dibujar(clave, crear_pluma):
    """Dibuja el glifo, en unidades de 1/100 em y con y hacia abajo, con la pluma que crea `crear_pluma(glyphset)`."""
    gs, nombre, upm = datos_de_glifo(clave)
    s = UNIDADES / upm
    pluma = crear_pluma(gs)
    gs[nombre].draw(TransformPen(pluma, (s, 0, 0, -s, 0, 0)))
    return pluma


@lru_cache(maxsize=None)
def trazo(clave):
    """Trazo SVG ('d', y hacia abajo, enteros) del glifo en unidades de 1/100 em."""
    return _dibujar(clave, lambda gs: SVGPathPen(gs, ntos=lambda v: str(round(v)))).getCommands()


@lru_cache(maxsize=None)
def contornos(clave):
    """Contornos poligonales del glifo, en unidades de 1/100 em con y hacia abajo."""
    return [[(round(x), round(y)) for x, y in c] for c in _dibujar(clave, Aplanador).contornos]
