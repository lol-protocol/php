"""Consultas sobre los CSV de datos/. Solo biblioteca estándar.

Ninguna función recibe una persona, una ficha ni un origen: trabajan con términos, años y regiones. Las
que hablan de causas devuelven correspondencias posibles de un **término** con su confianza, no
diagnósticos (ver «Qué no hace» en el README).

El código está repartido en consultas_causas.py, consultas_esperanza.py, consultas_londres.py, consultas_perfil.py; este módulo los reexporta.
"""
import consultas_causas
from consultas_causas import *  # noqa: F401,F403
from consultas_causas import _ORDEN_CONFIANZA, _region_por_pais  # noqa: F401  (privados: los usan las pruebas)
import consultas_esperanza
from consultas_esperanza import *  # noqa: F401,F403
from consultas_esperanza import _periodos_de_esperanza, _periodo_que_cubre  # noqa: F401  (privados: los usan las pruebas)
import consultas_londres
from consultas_londres import *  # noqa: F401,F403
from consultas_londres import _muertes_de_londres, _tasas_de_inglaterra  # noqa: F401  (privados: los usan las pruebas)
import consultas_perfil
from consultas_perfil import *  # noqa: F401,F403
from consultas_perfil import _perfil_de_periodo, _perfil  # noqa: F401  (privados: los usan las pruebas)

__all__ = consultas_causas.__all__ + consultas_esperanza.__all__ + consultas_londres.__all__ + consultas_perfil.__all__
