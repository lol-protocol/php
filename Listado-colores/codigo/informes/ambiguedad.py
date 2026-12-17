"""Informe de ambigüedad de Listado-colores: formas que designan más de un color.

Solo biblioteca estándar. Lo usa generar-tabla.py con las filas del gazetteer (exportes.filas_gazetteer) y la lista de
idiomas, y genera ambiguedad.md. Una forma es ambigua si en el gazetteer remite a más de un hex: los alias CSS (mismo
hex: gray y grey, aqua y cyan) no cuentan, porque son el mismo color.

Cuatro listas:
1. Dentro de un idioma, una misma forma con varios colores.
2. Entre idiomas, la misma forma con colores distintos en cada uno.
3. Dentro de un idioma, formas distintas que solo coinciden al normalizarlas (ver normalizacion.py).
4. Entre idiomas, igual que la 3.
En la 3 y la 4 solo entran los casos que no estén ya en la 1 y la 2.

El código está repartido en ambiguedad_calculo.py, ambiguedad_informe.py; este módulo los reexporta.
"""
import ambiguedad_calculo
from ambiguedad_calculo import *  # noqa: F401,F403
from ambiguedad_calculo import _agrupar, _clave_exacta, _clave_normalizada, _distancia_maxima, _colores, _varios_colores_en_un_idioma, _colores_distintos_entre_idiomas  # noqa: F401  (privados: los usan las pruebas)
import ambiguedad_informe
from ambiguedad_informe import *  # noqa: F401,F403
from ambiguedad_informe import _colores_md, _formas_md, _idiomas_md, _tabla  # noqa: F401  (privados: los usan las pruebas)

__all__ = ambiguedad_calculo.__all__ + ambiguedad_informe.__all__
