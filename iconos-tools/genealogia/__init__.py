"""Catalogo abstracto de genealogia: diagramas de parentesco sin texto.

Gramatica visual (colores, formas de los nodos y significado de cada estilo de enlace): ver "Como se leen" en
iconos-genealogia/README.md. Esta es la unica copia; aqui no se repite para que no se desfasen.

Hay un módulo por prefijo; `nodos.py` tiene los nodos y los diagramas que comparten.
"""
import comunes

from . import personas, personas_politicas, relaciones, estados, vistas, acciones, interfaz

ICONS = [icon for module in (personas, personas_politicas, relaciones, estados, vistas, acciones, interfaz) for icon in module.ICONS]
ICONS.extend(comunes.for_set('genealogia'))  # los que se llaman igual en otro set, definidos una vez en comunes.py
