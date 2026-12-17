"""Ajustes del build: dónde están los datos y la salida, y los límites que usa.

Las rutas se leen siempre como `ajustes.RAIZ`, `ajustes.CATALOGO`… (no copiadas): las pruebas las cambian aquí."""
from nucleo.rutas import CATALOGO, FUENTES, GENERADOS, RAIZ, SALIDA  # noqa: F401  (reexportados a propósito)

VERSION_GENERADOR = "0.10.0"
MAX_INTENTOS = 30  # reintentos de semilla para evitar duplicados visuales
MAX_DIF_CHROMIUM = 3.0  # diferencia media tolerada entre Chromium y el renderer raster
DENSIDAD_ALTA = 2  # los JPG se entregan también a 400×2800
GRANO_JPG = 0.018  # textura suave: sin grano, la variante JPG se confunde con las SVG
