"""Plantillas por movimiento literario.

Cada constructor recibe semilla, paleta y motivo, y devuelve una Escena.
Todo el azar sale de random.Random(semilla): misma entrada, misma salida.

Este paquete reparte el dibujo en archivos pequeños: paletas/, motivos/ y adornos/ (uno por tema o movimiento),
arquetipos.py (las capas de paisaje), colocacion.py (escalar y encajar un motivo) y paisaje.py (lo junta todo).
Aquí se reexporta lo que usa el resto del generador y los tests."""
from nucleo.color import contraste, luminancia  # noqa: F401  (se reexportan: los usan marca y los tests)
from .adornos import ADORNOS
from .arquetipos import ARQUETIPOS, NOMBRES_ARQUETIPOS
from .colocacion import MARGEN_LATERAL
from .motivos import AMBIENTALES, ESCALAS, FRENTE, MOTIVOS
from .motivos.realismo_magico_a import color_oro
from .paisaje import CONSTRUCTORES
from .paletas import MIN_CONTRASTE_FIGURA, PALETAS, paleta_legible

__all__ = ["ADORNOS", "AMBIENTALES", "ARQUETIPOS", "CONSTRUCTORES", "ESCALAS", "FRENTE", "MARGEN_LATERAL", "MIN_CONTRASTE_FIGURA",
           "MOTIVOS", "NOMBRES_ARQUETIPOS", "PALETAS", "color_oro", "contraste", "luminancia", "paleta_legible"]
