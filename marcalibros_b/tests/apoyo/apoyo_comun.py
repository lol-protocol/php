"""Lo que comparten todos los módulos de apoyo de las pruebas: el manifest del catálogo y los ids de sus piezas."""
from nucleo.rutas import del_catalogo

MANIFIESTO = del_catalogo("manifest.json")
PIEZAS = {e["id"] for e in MANIFIESTO["entradas"]}
