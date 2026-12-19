"""La verificación de ids de Project Gutenberg a mano: el CSV de revisión y cómo se aplica a la taxonomía."""
from nucleo.rutas import RAIZ
from .lista import TAXONOMIA, CSV_LISTA, CAMPOS, ESTADOS, url_de_busqueda, filas
from .aplicar import validar_filas, aplicar_texto, aplicar

__all__ = ["RAIZ", "TAXONOMIA", "CSV_LISTA", "CAMPOS", "ESTADOS", "url_de_busqueda", "filas", "validar_filas", "aplicar_texto", "aplicar"]
