"""Los datos que editor/index.html copia del generador: el catálogo de plantillas, las paletas y los sprites."""
from nucleo.rutas import RAIZ
from .contenido import COLUMNAS, PALETAS_EDITOR, CLAVES, paleta_del_editor, manifiesto_del_editor, catalogo, datos
from .miniaturas import SPRITES, escena_compacta, sprites

__all__ = ["RAIZ", "COLUMNAS", "PALETAS_EDITOR", "CLAVES", "paleta_del_editor", "manifiesto_del_editor", "catalogo", "datos", "SPRITES", "escena_compacta", "sprites"]
