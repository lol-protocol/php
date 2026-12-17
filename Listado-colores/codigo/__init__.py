"""El código de Listado-colores, repartido por tema en carpetas.

Los módulos se importan por su nombre de siempre (`import categorias`, `from md import celda`): al importar este paquete,
cada carpeta de abajo queda en `sys.path`. generar-tabla.py y pruebas/ hacen `import codigo` antes de importar el resto.

- nucleo/: constantes, helpers de texto y de Markdown, color (CIELAB, CIEDE2000), lectura y escritura de archivos, manifiesto.
- validacion/: los validadores de cada CSV y `validar_todo`, que los corre todos.
- informes/: los informes y páginas Markdown: ambigüedad, auditoría, categorías, cobertura y las páginas por idioma.
- revision/: el registro de revisión por hablantes nativos (@deprecated desde 2026-11-12) y su visor.
- exportadores/: JSONL, gazetteer, patrones de spaCy, léxico UD y la base SQLite.
- generacion/: arma los datos y el texto de cada archivo generado, y las opciones a petición (--sqlite, --conllu, --visor).
"""
import sys
from pathlib import Path

CARPETAS = ("nucleo", "validacion", "informes", "revision", "exportadores", "generacion")

for _carpeta in CARPETAS:
    _ruta = str(Path(__file__).resolve().parent / _carpeta)
    if _ruta not in sys.path:
        sys.path.append(_ruta)
