"""La verificación de ids de Project Gutenberg a mano: el CSV de revisión y cómo se aplica a la taxonomía."""
from .lista import TAXONOMIA, CSV_LISTA, CAMPOS, ESTADOS, url_de_busqueda, filas, escribir_csv
from .aplicar import validar_filas, aplicar_texto, aplicar

__all__ = ["TAXONOMIA", "CSV_LISTA", "CAMPOS", "ESTADOS", "url_de_busqueda", "filas", "escribir_csv", "validar_filas", "aplicar_texto", "aplicar"]
