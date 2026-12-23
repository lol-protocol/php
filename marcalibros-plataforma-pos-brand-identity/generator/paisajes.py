"""Los paisajes JPG de la marca: un cielo en degradado y capas de colinas o montañas."""
import math

import numpy as np
from PIL import Image

from azar import rng
from catalogo import ESCENAS, RGB, TAMANOS_PAISAJE
from dibujo import CALIDAD_JPG


def _perfil(r, n):
    """Curva del horizonte en [-1, 1], compuesta por ondas de distinta frecuencia."""
    coef = [(r.uniform(0.3, 1.0) / (k + 1), k + 1 + r.uniform(0, 1.5), r.uniform(0, 2 * math.pi))
            for k in range(4)]
    u = np.linspace(0, 1, n)
    s = sum(a * np.sin(2 * math.pi * f * u + p) for a, f, p in coef)
    return s / sum(a for a, _, _ in coef)


def paisaje(ancho, alto, escena):
    r = rng("paisaje", escena["slug"])
    yy = np.arange(alto)[:, None]
    xx = np.arange(ancho)[None, :]

    t = np.linspace(0, 1, alto)[:, None, None]
    arriba = np.array(RGB[escena["cielo"][0]], float)
    horizonte = np.array(RGB[escena["cielo"][1]], float)
    img = (arriba * (1 - t) + horizonte * t) * np.ones((1, ancho, 1))

    if escena.get("sol"):
        cx, cy, rad = 0.72 * ancho, 0.52 * alto, 0.09 * alto
        img[(xx - cx) ** 2 + (yy - cy) ** 2 <= rad ** 2] = RGB[escena["sol"]]

    capas = escena["capas"]
    n = len(capas)
    for i, nombre in enumerate(capas):
        base = 0.55 + 0.28 * i / max(n - 1, 1)     # las capas cercanas quedan más abajo
        s = _perfil(r, ancho)
        if escena["montanas"]:
            perfil = base * alto - alto * 0.35 * np.abs(s)
        else:
            perfil = base * alto - alto * 0.12 * s
        mezcla = 0.35 * (1 - i / max(n - 1, 1))    # las capas lejanas se funden con el horizonte
        color = np.array(RGB[nombre], float) * (1 - mezcla) + horizonte * mezcla
        img[yy >= perfil[None, :]] = color
    return img


def generar_paisajes(raiz):
    carpeta = raiz / "images"
    carpeta.mkdir(parents=True, exist_ok=True)
    generados = []
    for escena in ESCENAS:
        for ancho, alto in TAMANOS_PAISAJE:
            ruta = carpeta / f"paisaje-{escena['slug']}-{ancho}x{alto}.jpg"
            img = paisaje(ancho, alto, escena)
            Image.fromarray(np.clip(img, 0, 255).astype(np.uint8)).save(
                ruta, "JPEG", quality=CALIDAD_JPG, optimize=True)
            generados.append(ruta.name)
    return generados
