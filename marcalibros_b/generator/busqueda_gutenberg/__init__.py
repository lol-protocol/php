"""Buscar en Gutendex candidatos de Project Gutenberg para cada autor y obra, y prellenar el CSV de ids."""
from nucleo.rutas import RAIZ
from .consulta import API, consultar, fila_de_libro, informe
from .prellenado import MUERTE_CON_DERECHOS, elegir_candidato, prellenar, escribir_csv

__all__ = ["RAIZ", "API", "consultar", "fila_de_libro", "informe", "MUERTE_CON_DERECHOS", "elegir_candidato", "prellenar", "escribir_csv"]
