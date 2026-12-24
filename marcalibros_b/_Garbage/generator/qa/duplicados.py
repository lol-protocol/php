"""De qa/duplicados.py: dos funciones."""
import numpy as np
from PIL import Image

from qa.duplicados import UMBRAL_DUPLICADO, estirar_huella


def huella_visual(img: Image.Image):
    """@deprecated desde diciembre de 2026: nadie la llama (el generador usa muestreo.huella). Se conserva como referencia.

    Miniatura en color 8×56 de una imagen, como vector, para comparar parecido visual.
    Con gris, las piezas oscuras de paletas distintas se confunden entre sí. Sirve para
    comparar imágenes ya dibujadas; muestreo.huella no depende de Pillow."""
    miniatura = img.convert("RGB").resize((8, 56), Image.Resampling.BILINEAR)
    return estirar_huella(np.asarray(miniatura, dtype=float).ravel())


def revisar_duplicados(huellas: dict, umbral: float = UMBRAL_DUPLICADO):
    """@deprecated desde diciembre de 2026: nadie la llama (el generador usa parecido_a, pieza a pieza). Se conserva como referencia.

    Avisos de todos los pares de huellas que caen bajo el umbral."""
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
