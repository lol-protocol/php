"""Las páginas Markdown que genera Listado-colores: la tabla del README, las páginas por idioma y su índice.

El código está repartido en paginas_tablas.py, paginas_idioma.py; este módulo los reexporta.
"""
import paginas_tablas
from paginas_tablas import *  # noqa: F401,F403
import paginas_idioma
from paginas_idioma import *  # noqa: F401,F403

__all__ = paginas_tablas.__all__ + paginas_idioma.__all__
