"""El manifiesto de marcalibros_b: una fila por archivo con qué es, sus medidas, banderas y calidad."""
from .filas import COLUMNAS, archivos, fila
from .tsv import escribir_tsv, texto_del_manifiesto

__all__ = ["COLUMNAS", "archivos", "fila", "escribir_tsv", "texto_del_manifiesto"]
