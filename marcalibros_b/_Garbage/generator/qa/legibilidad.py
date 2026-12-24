"""De qa/legibilidad.py: una función."""
import numpy as np

from qa.legibilidad import UMBRAL_CAMBIO


def pixeles_de_motivo(con, sin):
    """@deprecated desde la versión 0.9: el generador usa muestreo.pixeles_de_motivo, que no rasteriza.
    Se conserva para comparar dos imágenes ya dibujadas.

    Píxeles que cambia el motivo en una miniatura: compara la misma escena dibujada
    con y sin él. Un motivo con pocos píxeles se pierde al reducir el marcalibros."""
    d = np.abs(np.asarray(con.convert("RGB"), dtype=int) - np.asarray(sin.convert("RGB"), dtype=int))
    return int((d.max(axis=2) > UMBRAL_CAMBIO).sum())
