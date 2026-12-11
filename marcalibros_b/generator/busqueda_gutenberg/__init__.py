"""Buscar en Gutendex candidatos de Project Gutenberg para cada autor y obra, y prellenar el CSV de ids."""
from nucleo.rutas import RAIZ
from .consulta import API, consultar, _fila, informe
from .prellenado import MUERTE_CON_DERECHOS, _elegir, prellenar, escribir_csv

__all__ = ["RAIZ", "API", "consultar", "_fila", "informe", "MUERTE_CON_DERECHOS", "_elegir", "prellenar", "escribir_csv"]
