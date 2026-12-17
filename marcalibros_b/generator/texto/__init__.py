"""Texto como vectores: contornos de glifos de una fuente, sin depender de fuentes del visor.

La fuente latina (Liberation Serif Cursiva, licencia OFL) se vende en datos/estaticos/fuentes/. Cada glifo
se convierte una sola vez a un contorno con 100 unidades por em (enteros, para que el SVG pese poco).
El SVG los define una vez y los reutiliza con <use>; el renderer raster rellena los mismos
contornos, así los dos salen iguales.

Las escrituras no latinas (japonés, chino, árabe/persa, devanagari) usan subconjuntos de fuentes Noto
(SIL OFL) y HarfBuzz para la composición (ligaduras árabes, conjuntos devanagari). Se declaran en
datos/estaticos/catalogo/escrituras.yaml. Un glifo se identifica con su «clave»: el carácter, para el latín (las piezas
latinas no cambian), o (fuente, número de glifo) para las demás escrituras."""
from .fuentes import CARPETA_FUENTES, RUTA_FUENTE, RUTA_ESCRITURAS, UNIDADES, _fuente, escrituras, fuente_de_idioma, _extra, soporta, id_glifo, avance
from .glifos import _Aplanador, _glifo, trazo, contornos
from .composicion import _componer_linea, _ancho_linea, _NO_ABRE_LINEA, _partir, _glifos_de_linea, componer

__all__ = ["CARPETA_FUENTES", "RUTA_FUENTE", "RUTA_ESCRITURAS", "UNIDADES", "_fuente", "escrituras", "fuente_de_idioma", "_extra", "soporta", "id_glifo", "avance", "_Aplanador", "_glifo", "trazo", "contornos", "_componer_linea", "_ancho_linea", "_NO_ABRE_LINEA", "_partir", "_glifos_de_linea", "componer"]
