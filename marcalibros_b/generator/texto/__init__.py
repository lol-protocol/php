"""Texto como vectores: contornos de glifos de una fuente, sin depender de fuentes del visor.

La fuente latina (Liberation Serif Cursiva, licencia OFL) se vende en datos/estaticos/fuentes/. Cada glifo
se convierte una sola vez a un contorno con 100 unidades por em (enteros, para que el SVG pese poco).
El SVG los define una vez y los reutiliza con <use>; el renderer raster rellena los mismos
contornos, así los dos salen iguales.

Las escrituras no latinas (japonés, chino, árabe/persa, devanagari) usan subconjuntos de fuentes Noto
(SIL OFL) y HarfBuzz para la composición (ligaduras árabes, conjuntos devanagari). Se declaran en
datos/estaticos/catalogo/escrituras.yaml. Un glifo se identifica con su «clave»: el carácter, para el latín (las piezas
latinas no cambian), o (fuente, número de glifo) para las demás escrituras."""
from .fuentes import CARPETA_FUENTES, RUTA_FUENTE, RUTA_ESCRITURAS, UNIDADES, fuente_latina, escrituras, fuente_de_idioma, fuente_no_latina, soporta, id_glifo, avance
from .glifos import Aplanador, datos_de_glifo, trazo, contornos
from .composicion import componer_linea, ancho_de_linea, NO_ABRE_LINEA, partir_en_lineas, glifos_de_linea, componer

__all__ = ["CARPETA_FUENTES", "RUTA_FUENTE", "RUTA_ESCRITURAS", "UNIDADES", "fuente_latina", "escrituras", "fuente_de_idioma", "fuente_no_latina", "soporta", "id_glifo", "avance", "Aplanador", "datos_de_glifo", "trazo", "contornos", "componer_linea", "ancho_de_linea", "NO_ABRE_LINEA", "partir_en_lineas", "glifos_de_linea", "componer"]
