"""Adornos propios de cada movimiento: se dibujan al final, ya elegida la franja de texto, y la respetan."""
from . import gotico_magico, realismo_a_vanguardias, barroco_a_simbolismo, renacimiento_a_oriente

# Romanticismo no lleva adorno: lo dibuja todo el paisaje.
ADORNOS = {"romanticismo": None}
for _m in (gotico_magico, realismo_a_vanguardias, barroco_a_simbolismo, renacimiento_a_oriente):
    ADORNOS.update(_m.ADORNOS)
