"""Duplicados visuales: la huella de una pieza y su parecido con las de su movimiento."""
import numpy as np
from PIL import Image


UMBRAL_DUPLICADO = 6.0  # diferencia media (0–255) bajo la cual dos piezas se consideran casi iguales


def estirar_huella(v):
    """Estira el rango de una huella a 0–255: en paletas oscuras todas las capas caen en pocos
    valores y, sin esto, dos composiciones distintas parecerían iguales."""
    return (v - v.min()) * (255.0 / max(v.max() - v.min(), 1.0))


def huella_visual(img: Image.Image):
    """Miniatura en color 8×56 de una imagen, como vector, para comparar parecido visual.
    Con gris, las piezas oscuras de paletas distintas se confunden entre sí. (El generador usa
    muestreo.huella, que no depende de Pillow; esta sirve para comparar imágenes ya dibujadas.)"""
    miniatura = img.convert("RGB").resize((8, 56), Image.Resampling.BILINEAR)
    return estirar_huella(np.asarray(miniatura, dtype=float).ravel())


def parecido_a(huella, otras: dict, umbral: float = UMBRAL_DUPLICADO):
    """(id, diferencia) de la pieza más parecida si cae bajo el umbral; si no, None."""
    if not otras:
        return None
    ids = list(otras)
    d = np.abs(np.stack([otras[i] for i in ids]) - huella).mean(axis=1)
    k = int(d.argmin())
    return (ids[k], float(d[k])) if d[k] < umbral else None


def revisar_duplicados(huellas: dict, umbral: float = UMBRAL_DUPLICADO):
    ids = list(huellas)
    if len(ids) < 2:
        return []
    M = np.stack([huellas[i] for i in ids])
    avisos = []
    for i in range(len(ids) - 1):
        d = np.abs(M[i + 1:] - M[i]).mean(axis=1)
        for j in np.nonzero(d < umbral)[0]:
            avisos.append(f"{ids[i]} ≈ {ids[i + 1 + j]} (diferencia {d[j]:.1f})")
    return avisos
