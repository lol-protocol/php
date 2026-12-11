"""Chromium: rasterizar los SVG de verdad para el QA y las hojas de revisión."""
import os
import shutil
import subprocess
import tempfile
from pathlib import Path

import numpy as np
from PIL import Image

from nucleo import muestreo
from nucleo.render_raster import a_imagen
from nucleo.escena import ALTO, ANCHO

from .ajustes import MAX_DIF_CHROMIUM


def chromium():
    """Ruta del binario de Chromium: variable CHROMIUM o los nombres habituales."""
    candidatos = [os.environ.get("CHROMIUM"), "/opt/pw-browsers/chromium"]
    candidatos += [shutil.which(n) for n in ("chromium", "chromium-browser", "google-chrome", "chrome")]
    return next((c for c in candidatos if c and Path(c).exists()), None)


def rasterizar_svg(ruta, ancho=ANCHO, alto=ALTO):
    """Rasteriza el SVG real con Chromium headless a ancho×alto exactos (por defecto, el tamaño de una pieza)."""
    binario = chromium()
    if not binario:
        raise RuntimeError("no se encontró Chromium (define la variable CHROMIUM)")
    # El viewport headless es más bajo que --window-size: se pide una ventana mayor
    # y se recorta. El SVG se carga como <img>, igual que lo servirá el lector.
    with tempfile.TemporaryDirectory() as tmp:
        salida = Path(tmp) / "r.png"
        pagina = Path(tmp) / "p.html"
        pagina.write_text(
            '<!doctype html><body style="margin:0;background:#f0f">'
            f'<img src="{ruta.resolve().as_uri()}" width="{ancho}" height="{alto}" style="display:block">',
            encoding="utf-8")
        subprocess.run(
            [binario, "--headless", "--no-sandbox", "--disable-gpu", "--hide-scrollbars",
             f"--window-size={ancho},{alto + 300}", f"--screenshot={salida}", pagina.as_uri()],
            capture_output=True, check=True, timeout=60,
        )
        img = Image.open(salida).convert("RGB").crop((0, 0, ancho, alto))
    if img.size != (ancho, alto):
        raise RuntimeError(f"Chromium devolvió {img.size}, esperado {(ancho, alto)}")
    return img


def imagen_para_revision(entrada, esc, ruta):
    """JPG: se abre el archivo tal cual. SVG: se rasteriza con Chromium (QA fijo).
    Si Chromium no está, el build falla: el renderer raster ya no sirve de respaldo
    silencioso porque no verifica el archivo SVG real."""
    if entrada["formato"] == "jpg":
        return Image.open(ruta).convert("RGB"), "archivo"
    img = rasterizar_svg(ruta)
    # El SVG real debe parecerse al renderer raster; si no, algo diverge.
    dif = float(np.abs(np.asarray(img, float) - np.asarray(a_imagen(esc).convert("RGB"), float)).mean())
    if dif > MAX_DIF_CHROMIUM:
        raise RuntimeError(f"{entrada['id']}: SVG y renderer raster difieren {dif:.1f}/255")
    return img, f"svg vía Chromium (dif. {dif:.1f})"


def _recorte_franja(esc):
    """Colores de la franja de texto, muestreados sin rasterizar (ver muestreo.py)."""
    return muestreo.franja_colores(esc)
