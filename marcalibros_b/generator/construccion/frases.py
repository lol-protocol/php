"""Las frases horneadas en la franja: cuáles hay y a qué piezas les toca una."""
import hashlib
from functools import lru_cache

import yaml

from . import ajustes


@lru_cache(maxsize=1)
def cargar_frases():
    return yaml.safe_load((ajustes.CATALOGO / "frases.yaml").read_text(encoding="utf-8"))


def _fraccion(clave):
    """Número en [0, 1) derivado de una cadena: reparto al azar pero reproducible."""
    return int(hashlib.sha256(clave.encode("utf-8")).hexdigest()[:8], 16) / 2 ** 32


def elegir_frase(ident, movimiento, frases):
    """Frase de la pieza o None. Unas `proporcion_con_frase` de las piezas llevan una (o la de
    `proporcion_por_movimiento`, si el movimiento tiene pocas frases y así no se repiten tanto); la elige
    entre las del movimiento (y las de los movimientos que éste comparte: `usa_tambien`)."""
    reparto = frases["reparto"]
    proporcion = reparto.get("proporcion_por_movimiento", {}).get(movimiento, reparto["proporcion_con_frase"])
    pool = list(frases["movimientos"].get(movimiento, []))
    for otro in reparto.get("usa_tambien", {}).get(movimiento, []):
        pool += frases["movimientos"].get(otro, [])
    if not pool or _fraccion("frase/" + ident) >= proporcion:
        return None
    return pool[int(_fraccion("frase-n/" + ident) * len(pool))]
