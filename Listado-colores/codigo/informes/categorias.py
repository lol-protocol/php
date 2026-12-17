"""Categorías gramaticales de las palabras de color (categorias.csv): validación y el informe categorias.md.

Solo biblioteca estándar. Lo usa generar-tabla.py. Cada fila dice que una palabra de color puede aparecer con una
categoría gramatical (UPOS de Universal Dependencies: ADJ, NOUN, PROPN o VERB) y da una frase de ejemplo con esa
categoría. Son las lecturas posibles de la palabra, no cuántas veces ocurre cada una. Cubre las palabras de una sola
palabra de dos idiomas: inglés (los nombres CSS de una palabra y los términos del léxico que no son CSS) y español (los
lemas de una palabra del léxico básico). Lo escribió un asistente de IA y nadie con dominio nativo lo ha revisado.

El código está repartido en categorias_palabras.py, categorias_validar.py, categorias_informe.py; este módulo los reexporta.
"""
import categorias_palabras
from categorias_palabras import *  # noqa: F401,F403
import categorias_validar
from categorias_validar import *  # noqa: F401,F403
import categorias_informe
from categorias_informe import *  # noqa: F401,F403

__all__ = categorias_palabras.__all__ + categorias_validar.__all__ + categorias_informe.__all__
