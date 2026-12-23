"""Revisión por hablantes nativos de Listado-colores: validación de revisiones.csv, el informe revisiones.md y el visor HTML.

@deprecated desde el 2026-11-12: la persona decidió que no habrá revisión por hablantes nativos, así que este flujo (este módulo,
revisiones.csv, revisiones.md y visor-plantilla.html) no se mantiene ni se amplía. Sigue funcionando, lo ejecuta generar-tabla.py y
lo cubren las pruebas; se conserva por si alguien quiere usarlo, no se borra.

Solo biblioteca estándar. Lo usa generar-tabla.py. Casi todo el contenido del proyecto lo escribió un asistente de IA sin
revisión de hablantes nativos; revisiones.csv es el registro de quién ha revisado qué. Cada fila dice que una persona
revisó un elemento (el nombre de un color en un idioma, sus significados, un concepto del léxico o las categorías
gramaticales de un concepto) y con qué resultado. El archivo empieza vacío: mientras no haya filas, nada está revisado.

El código está repartido en revision_datos.py, revision_validar.py, revision_informe.py, revision_texto.py, revision_visor.py; este módulo los reexporta.
"""
import revision_datos
from revision_datos import *  # noqa: F401,F403
import revision_validar
from revision_validar import *  # noqa: F401,F403
from revision_validar import _lugar  # noqa: F401  (privados: los usan las pruebas)
import revision_informe
import revision_texto
from revision_informe import *  # noqa: F401,F403
from revision_texto import *  # noqa: F401,F403
import revision_visor
from revision_visor import *  # noqa: F401,F403

__all__ = revision_datos.__all__ + revision_validar.__all__ + revision_informe.__all__ + revision_texto.__all__ + revision_visor.__all__
