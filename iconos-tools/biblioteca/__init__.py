"""Catálogo abstracto de biblioteca: volúmenes, géneros por forma y patrón, estados por relleno, acciones por movimiento.

Hay un módulo por prefijo.
"""
import comunes

from . import libros, generos, formatos, estados, acciones, atributos, interfaz

ICONS = [icon for module in (libros, generos, formatos, estados, acciones, atributos, interfaz) for icon in module.ICONS]
ICONS.extend(comunes.for_set('biblioteca'))  # los que se llaman igual en otro set, definidos una vez en comunes.py
