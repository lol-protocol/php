#!/usr/bin/env python3
"""Primitivas para iconos abstractos 2.5D, sin texto.

Un icono se define una sola vez (solidos con extrusion, enlaces y marcas) y se
renderiza en tres variantes: color, lineas y gris.

Este archivo es la fachada: el código está en piezas/, un módulo por tema.
"""
from piezas.barrido import exact_sweep  # noqa: F401
from piezas.color import BASE, SHADOW, gray, gray_level, mix, theme_style, tones  # noqa: F401
from piezas.enlaces import BAR  # noqa: F401
from piezas.formas import Block, Disc, RPoly, Shape  # noqa: F401
from piezas.geometria import arc_path, circle_path, fmt, hull, in_convex, poly_path, pt  # noqa: F401
from piezas.icono import Icon, sprite  # noqa: F401
from piezas.volumenes import GRAY_GAP, INSET, LIGHT, LINE_MAX, LINE_MIN  # noqa: F401
