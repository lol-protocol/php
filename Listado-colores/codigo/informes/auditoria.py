"""Auditoría automática de nombres-completos.csv: marca los nombres sospechosos, sin corregir nada.

Solo biblioteca estándar. Lo usa generar-tabla.py con las filas ya validadas de nombres-completos.csv y genera
auditoria-nombres.md. El README admite que los 31.935 nombres no se han verificado uno a uno contra otra fuente; esto
no lo hace, pero mira cosas que sí se pueden comprobar sin una fuente: caracteres raros, mojibake, forma Unicode,
mayúsculas, frases, duplicados que solo se distinguen por un acento o un guion, y hex repetidos. Un hallazgo no es un error:
el generador sigue aceptando el archivo.

El código está repartido en auditoria_analisis.py, auditoria_informe.py; este módulo los reexporta.
"""
import auditoria_analisis
from auditoria_analisis import *  # noqa: F401,F403
from auditoria_analisis import _clave, _alguno  # noqa: F401  (privados: los usan las pruebas)
import auditoria_informe
from auditoria_informe import *  # noqa: F401,F403
from auditoria_informe import _nombres_md, _miles, _porcentaje, _nombre_del_signo, _lista  # noqa: F401  (privados: los usan las pruebas)

__all__ = auditoria_analisis.__all__ + auditoria_informe.__all__
