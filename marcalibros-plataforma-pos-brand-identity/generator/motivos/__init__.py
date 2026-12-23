"""Motivos visuales de los marcalibros (lienzo de 1400 x 200).

Cada motivo recibe un generador aleatorio determinista `r` y tres colores de la
paleta: `c1` (principal, siempre con buen contraste sobre el fondo), `c2`
(secundario) y `fondo`. Devuelve una lista de figuras en este formato:

    ("rect", x, y, ancho, alto, color)
    ("circle", cx, cy, radio, color)
    ("poly", [(x, y), ...], color)
    ("line", [(x, y), ...], color, grosor)
    ("ring", cx, cy, radio, color, grosor)

Los colores son nombres de la paleta, nunca valores hex. El generador agrupa las
figuras vecinas del mismo tipo y color para que el SVG pese poco, así que
conviene ordenar las figuras por color cuando el orden de apilado no importa.

Hay un módulo por categoría, con sus motivos y su tabla MOTIVOS, y lo que comparten está en `trazos.py`.
Ningún motivo incluye texto legible ni símbolos de una religión, institución o marca concretas: los libros
sagrados, por ejemplo, se representan con luz, geometría y rollos, que sirven para cualquier tradición.
"""
from . import (
    barroco, cartas, ciencia, clasicismo, cocina, cuentos, diarios, diccionarios, discursos, filosofia, gotico,
    historia, leyes, libros_sagrados, manuales, modernismo, modernismo_anglosajon, naturalismo, periodismo,
    poesia, realismo, realismo_magico, romanticismo, simbolismo, teatro, vanguardias, viajes,
)

# El orden es el de los nombres en el manifiesto.
_MODULOS = (
    romanticismo, realismo, naturalismo, modernismo, vanguardias, gotico, barroco, clasicismo, simbolismo,
    realismo_magico, manuales, libros_sagrados, leyes, cartas, diarios, ciencia, cocina, filosofia, teatro,
    viajes, modernismo_anglosajon, cuentos, poesia, historia, periodismo, diccionarios, discursos,
)

assert sum(len(m.MOTIVOS) for m in _MODULOS) == len(set().union(*(m.MOTIVOS for m in _MODULOS))), "un motivo está definido dos veces"

MOTIVOS = {clave: dibujar for m in _MODULOS for clave, (_, dibujar) in m.MOTIVOS.items()}
# Nombre de cada motivo tal como se muestra a las personas.
NOMBRES_MOTIVO = {clave: nombre for m in _MODULOS for clave, (nombre, _) in m.MOTIVOS.items()}
