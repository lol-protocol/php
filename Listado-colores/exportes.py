"""Exportes de Listado-colores para tuberías de PLN: JSONL, TSV, patrones de spaCy, léxico y ejemplos de Universal Dependencies y una base SQLite.

Lo usa generar-tabla.py con los datos ya leídos y validados (un diccionario `d`, ver `datos` en main() de
generar-tabla.py). Las funciones de texto (colores_jsonl, gazetteer_tsv) son deterministas, así que
--comprobar puede compararlas byte a byte con los archivos de exportes/. La base SQLite no se guarda
en el repositorio: se construye con `python3 generar-tabla.py --sqlite ruta.db`, y --comprobar la
construye en memoria y verifica que los recuentos coincidan con los CSV.

El código está repartido en exportes_jsonl.py, exportes_colores.py, exportes_nlp.py, exportes_sqlite.py; este módulo los reexporta.
"""
import exportes_jsonl
from exportes_jsonl import *  # noqa: F401,F403
from exportes_jsonl import _json, _rgb  # noqa: F401  (privados: los usan las pruebas)
import exportes_colores
from exportes_colores import *  # noqa: F401,F403
import exportes_nlp
from exportes_nlp import *  # noqa: F401,F403
from exportes_nlp import _feats_ud  # noqa: F401  (privados: los usan las pruebas)
import exportes_sqlite
from exportes_sqlite import *  # noqa: F401,F403

__all__ = exportes_jsonl.__all__ + exportes_colores.__all__ + exportes_nlp.__all__ + exportes_sqlite.__all__
