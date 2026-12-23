"""Lo que comparten los módulos de pruebas: los datos reales (carga.py), el proyecto reducido (proyecto.py), los casos (casos.py), la base de las pruebas de main() (caso_programa.py) y lo que repiten varios módulos de un tema (bases.py).

Cada `test_*.py` hace `from .apoyo import *`; esta fachada junta todo para que no tengan que saber dónde está cada cosa.
"""
from .carga import *  # noqa: F401,F403
from .proyecto import *  # noqa: F401,F403
from .casos import *  # noqa: F401,F403
from .caso_programa import *  # noqa: F401,F403
from .bases import *  # noqa: F401,F403
