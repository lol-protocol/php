"""Validación de los CSV de Listado-colores: cada validar_* agrega mensajes a `errores` y no escribe nada.

Lo usa generar-tabla.py (y las pruebas, que lo alcanzan a través de él).

El código está repartido en validadores_tablas.py, validadores_fuentes.py, validadores_lexico.py, validadores_alias.py; este módulo los reexporta.
"""
import validadores_tablas
from validadores_tablas import *  # noqa: F401,F403
import validadores_fuentes
from validadores_fuentes import *  # noqa: F401,F403
import validadores_lexico
from validadores_lexico import *  # noqa: F401,F403
import validadores_alias
from validadores_alias import *  # noqa: F401,F403

__all__ = validadores_tablas.__all__ + validadores_fuentes.__all__ + validadores_lexico.__all__ + validadores_alias.__all__
