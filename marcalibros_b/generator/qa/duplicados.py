"""Duplicados visuales: la huella de una pieza y su parecido con las de su movimiento."""
import numpy as np


UMBRAL_DUPLICADO = 6.0  # diferencia media (0–255) bajo la cual dos piezas se consideran casi iguales


def estirar_huella(v):
    """Estira el rango de una huella a 0–255: en paletas oscuras todas las capas caen en pocos
    valores y, sin esto, dos composiciones distintas parecerían iguales."""
    return (v - v.min()) * (255.0 / max(v.max() - v.min(), 1.0))


def parecido_a(huella, otras: dict, umbral: float = UMBRAL_DUPLICADO):
    """(id, diferencia) de la pieza más parecida si cae bajo el umbral; si no, None."""
    if not otras:
        return None
    ids = list(otras)
    d = np.abs(np.stack([otras[i] for i in ids]) - huella).mean(axis=1)
    k = int(d.argmin())
    return (ids[k], float(d[k])) if d[k] < umbral else None
