"""Legibilidad: que el motivo se vea en miniatura y que el texto de la franja tenga contraste."""
import numpy as np

from nucleo.color import luminancia_rgb, razon, rgb


ESCALA_MINIATURA = 0.25  # tamaño de lectura aproximado: 50×350


MIN_PIXELES_MOTIVO = 30  # píxeles de la miniatura que el motivo debe cambiar


UMBRAL_CAMBIO = 40  # diferencia por canal (0–255) para contar un píxel como cambiado


# Blanco y casi negro: con los tonos crema y azul de marca hacían falta 121 velos más.
TONOS_TEXTO = {"claro": "#FFFFFF", "oscuro": "#111111"}


MIN_CONTRASTE_TEXTO = 4.5  # texto normal WCAG AA, medido solo dentro de la franja reservada


OPACIDADES_VELO = (0.35, 0.5, 0.65, 0.8)


def pixeles_de_motivo(con, sin):
    """@deprecated desde la versión 0.9: el generador usa muestreo.pixeles_de_motivo, que no rasteriza.
    Se conserva para comparar dos imágenes ya dibujadas.

    Píxeles que cambia el motivo en una miniatura: compara la misma escena dibujada
    con y sin él. Un motivo con pocos píxeles se pierde al reducir el marcalibros."""
    d = np.abs(np.asarray(con.convert("RGB"), dtype=int) - np.asarray(sin.convert("RGB"), dtype=int))
    return int((d.max(axis=2) > UMBRAL_CAMBIO).sum())


def color_contrario(tono):
    """El color del velo que va detrás de un texto: el del otro tono."""
    return TONOS_TEXTO["oscuro" if tono == "claro" else "claro"]


def contraste_texto(img, tono):
    """Contraste que alcanza el 90 % de los píxeles (percentil 10) de `img` con el tono de
    texto dado. Se usa el percentil, no la media: un solo tono medio ya vuelve ilegible
    el texto en esa zona."""
    colores = img if isinstance(img, np.ndarray) else np.asarray(img.convert("RGB"))  # imagen o colores (n, 3) muestreados
    lum = luminancia_rgb(colores)
    lt = luminancia_rgb(np.array(rgb(TONOS_TEXTO[tono])))
    return float(np.percentile(razon(lum, lt), 10))


def mejor_texto(img):
    """(tono, contraste) del tono de texto, 'claro' u 'oscuro', que mejor se lee sobre `img`."""
    return max(((n, contraste_texto(img, n)) for n in TONOS_TEXTO), key=lambda t: t[1])
