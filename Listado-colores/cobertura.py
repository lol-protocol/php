"""Informe cobertura.md: lo que falta o es ambiguo en los datos de Listado-colores, calculado de los CSV.

Solo biblioteca estándar. Lo usa generar-tabla.py. No corrige nada ni hace fallar la generación: dice dónde están los huecos
(conceptos del léxico sin lema en un idioma, idiomas sin categorías gramaticales) y las ambigüedades que no son errores de un
archivo pero que quien use los datos debe conocer (dos colores con el mismo nombre en un idioma, un lema que sirve para dos
colores distintos).

El código está repartido en cobertura_datos.py, cobertura_informe.py; este módulo los reexporta.
"""
import cobertura_datos
from cobertura_datos import *  # noqa: F401,F403
import cobertura_informe
from cobertura_informe import *  # noqa: F401,F403
from cobertura_informe import _codigos  # noqa: F401  (privados: los usan las pruebas)

__all__ = cobertura_datos.__all__ + cobertura_informe.__all__
