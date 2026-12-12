"""Dónde está el Chromium y con qué tamaños de ventana se prueba."""
import os
import shutil
import sys
from pathlib import Path

CANDIDATOS = ("/opt/pw-browsers/chromium", "google-chrome", "chromium", "chromium-browser")
TAMANIOS = {"escritorio": (1280, 900), "móvil": (390, 844)}


def buscar_chromium():
    if os.environ.get("CHROMIUM"):
        return os.environ["CHROMIUM"]
    for candidato in CANDIDATOS:
        ruta = candidato if Path(candidato).exists() else shutil.which(candidato)
        if ruta:
            return str(ruta)
    sys.exit("No encuentro Chromium: indícalo con la variable CHROMIUM.")
