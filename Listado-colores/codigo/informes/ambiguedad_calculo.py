"""Cálculo de las formas que designan más de un color: agrupación por forma y distancia entre los colores.

El código está repartido en ambiguedad_bandas.py, ambiguedad_colores.py; este módulo los reexporta.
"""
import ambiguedad_bandas
from ambiguedad_bandas import *  # noqa: F401,F403
from ambiguedad_bandas import _agrupar, _clave_exacta, _clave_normalizada  # noqa: F401  (privados: los usan las pruebas)
import ambiguedad_colores
from ambiguedad_colores import *  # noqa: F401,F403
from ambiguedad_colores import _distancia_maxima, _colores, _varios_colores_en_un_idioma, _colores_distintos_entre_idiomas  # noqa: F401  (privados: los usan las pruebas)

__all__ = ambiguedad_bandas.__all__ + ambiguedad_colores.__all__
