"""Buscar en Gutendex candidatos de Project Gutenberg para cada autor y obra, y prellenar el CSV de ids."""
from .consulta import API, consultar, fila_de_libro, informe
from .prellenado import elegir_candidato, prellenar, escribir_csv

__all__ = ["API", "consultar", "fila_de_libro", "informe", "elegir_candidato", "prellenar", "escribir_csv"]
