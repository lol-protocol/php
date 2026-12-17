"""El paisaje de cada movimiento: cielo, sol, capas, motivo, franja de texto y adorno."""
import random

from nucleo.escena import ALTO, ANCHO, Escena, FRANJAS_Y, FRANJA_ALTO, FRANJA_X, MARGEN_FRANJA
from .adornos import ADORNOS
from .arquetipos import ARQUETIPOS
from .colocacion import _poner_motivo
from .motivos import AMBIENTALES, FRENTE
from .paletas import paleta_legible


def elegir_franja(obstaculos):
    """Primera franja vertical, por orden de preferencia, que no toca ningún obstáculo
    (y0, y1). Casi siempre es la central: el cielo y los motivos de cielo quedan arriba y
    los de suelo abajo. None si no cabe."""
    for y0, _ in FRANJAS_Y:
        y1 = y0 + FRANJA_ALTO
        if all(o1 < y0 - MARGEN_FRANJA or o0 > y1 + MARGEN_FRANJA for o0, o1 in obstaculos):
            return (FRANJA_X[0], y0, FRANJA_X[1], y1)
    return None


def _paisaje(movimiento):
    def construir(semilla, paleta, motivo, grano=0.0, arquetipo="colinas", ocultar_motivo=False):
        rng = random.Random(semilla)
        rng.nivel = rng.uniform(-0.07, 0.07)  # desplaza todo el horizonte: cambia la silueta global
        rng.ocultar = ocultar_motivo
        p = paleta_legible(paleta)
        esc = Escena(semilla=semilla, grano=grano)
        # Cielo claro arriba o abajo: cambia mucho la huella visual sin cambiar la paleta.
        if rng.random() < 0.4:
            esc.degradado(p["cielo_bajo"], p["cielo_alto"])
        else:
            esc.degradado(p["cielo_alto"], p["cielo_bajo"])

        if motivo == "luna":
            cx, cy, r = rng.uniform(0.3, 0.6) * ANCHO, rng.uniform(0.10, 0.22) * ALTO, 46
        else:
            cx, cy, r = rng.uniform(0.3, 0.7) * ANCHO, rng.uniform(0.08, 0.24) * ALTO, rng.uniform(20, 30)
        esc.circulo(cx, cy, r, p["sol"])
        esc.sol = (cx, cy, r)
        obstaculos = [(cy - r, cy + r)]

        suelos = []
        entre_capas = (lambda altura: suelos.append(altura)) if motivo in FRENTE else (
            lambda altura: (suelos.append(altura), _poner_motivo(esc, rng, p, altura, motivo)))
        ARQUETIPOS[arquetipo](esc, rng, p, entre_capas)
        if motivo in FRENTE:
            _poner_motivo(esc, rng, p, suelos[0], motivo)
        bbox = getattr(rng, "bbox_motivo", None)
        esc.bbox_motivo = bbox
        if bbox and motivo not in AMBIENTALES:
            obstaculos.append((bbox[1], bbox[3]))
        esc.franja = elegir_franja(obstaculos)
        if ADORNOS[movimiento]:
            ADORNOS[movimiento](esc, rng, p, esc.franja, motivo)
        return esc
    return construir


CONSTRUCTORES = {m: _paisaje(m) for m in ADORNOS}
