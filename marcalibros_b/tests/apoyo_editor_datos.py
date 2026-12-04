"""Lo que comparten las pruebas de los datos del editor."""
from pathlib import Path


RAIZ = Path(__file__).resolve().parent.parent


def _escena_desde_compacta(compacta):
    from scene import Escena
    e = Escena(semilla=0)
    for p in compacta:
        if p[0] == "g":
            e.degradado(p[1], p[2])
            if p[3]:
                e.primitivas[-1]["paradas"] = [tuple(x) for x in p[3]]
        elif p[0] == "c":
            e.circulo(p[1], p[2], p[3], p[4])
        elif p[0] == "p":
            e.poligono(list(zip(p[2][0::2], p[2][1::2])), p[1])
        elif p[0] == "v":
            e.velo(p[1], p[2], p[3], p[4], p[5], p[6])
    return e
