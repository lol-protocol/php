"""Ajustes del build: dónde está el catálogo y los límites que usa.

RAIZ y CATALOGO se leen siempre como `ajustes.RAIZ` / `ajustes.CATALOGO` (no copiados): las pruebas los cambian aquí."""
from pathlib import Path

VERSION_GENERADOR = "0.10.0"
MAX_INTENTOS = 30  # reintentos de semilla para evitar duplicados visuales
RAIZ = Path(__file__).resolve().parent.parent.parent
CATALOGO = RAIZ / "catalog"
MAX_DIF_CHROMIUM = 3.0  # diferencia media tolerada entre Chromium y el renderer raster
DENSIDAD_ALTA = 2  # los JPG se entregan también a 400×2800
GRANO_JPG = 0.018  # textura suave: sin grano, la variante JPG se confunde con las SVG
