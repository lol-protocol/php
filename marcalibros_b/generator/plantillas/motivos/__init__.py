"""Motivos de las plantillas: la función que dibuja cada uno, su escala y si va al frente o por todo el lienzo.

Cada archivo define sus MOTIVOS, ESCALAS (y, si los hay, FRENTE y AMBIENTALES); aquí se juntan."""
from . import (romantico_a, romantico_b, edificios, objetos, muerte_y_poder, naturaleza,
               gotico, realismo_magico_a, realismo_magico_b, realismo, naturalismo, modernismo,
               vanguardias, barroco, clasicismo, simbolismo, renacimiento, ilustracion,
               expresionismo, surrealismo, oriente)

MODULOS = (romantico_a, romantico_b, edificios, objetos, muerte_y_poder,
           naturaleza, gotico, realismo_magico_a, realismo_magico_b, realismo,
           naturalismo, modernismo, vanguardias, barroco, clasicismo,
           simbolismo, renacimiento, ilustracion, expresionismo, surrealismo,
           oriente)

MOTIVOS, ESCALAS, FRENTE, AMBIENTALES = {}, {}, set(), set()
for _m in MODULOS:
    MOTIVOS.update(_m.MOTIVOS)
    ESCALAS.update(getattr(_m, "ESCALAS", {}))
    FRENTE |= getattr(_m, "FRENTE", set())
    AMBIENTALES |= getattr(_m, "AMBIENTALES", set())
