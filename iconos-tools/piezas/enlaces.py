"""Los enlaces entre volúmenes: rayas, vínculos con travesaño, dobles y cortados."""
import math

from .color import tones
from .geometria import fmt, polylines_path, pt, trim, unit
from .volumenes import LINE_MAX, LINE_MIN

BAR = 2.8  # un enlace mas grueso es una barra a proposito (relationship_blood_bond, action_connect): no se normaliza
DASHES = {'line': '', 'dashed': ' stroke-dasharray="4 4.5"', 'dotted': ' stroke-dasharray="0.1 5.2"',
          'dashdot': ' stroke-dasharray="5 4.4 0.1 4.4"'}


def _middle(a, b):
    return ((a[0] + b[0]) / 2, (a[1] + b[1]) / 2)


def _axis(points):
    """(inicio, final, dirección x, dirección y) de la recta que une los extremos."""
    a, b = points[0], points[-1]
    return a, b, *unit((b[0] - a[0], b[1] - a[1]))


def _tie(points, visible):
    """Vínculo lateral (entre hermanos, hermanastros, cuñados): una raya con un travesaño en el medio."""
    a, b, ux, uy = _axis(points)
    x, y = _middle(a, b)
    return visible(points) + f'M{pt((x - uy * 3.6, y + ux * 3.6))}L{pt((x + uy * 3.6, y - ux * 3.6))}'


def _double(points, visible):
    """Dos rayas paralelas."""
    a, b, ux, uy = _axis(points)
    return ''.join(visible([(a[0] - uy * s, a[1] + ux * s), (b[0] - uy * s, b[1] + ux * s)]) for s in (-1.9, 1.9))


def _cut(points, visible):
    """Una raya interrumpida por dos trazos inclinados."""
    a, b, ux, uy = _axis(points)
    x, y = _middle(a, b)
    gap, ang = 5.6, math.radians(62)
    vx, vy = unit((ux * math.cos(ang) - uy * math.sin(ang), ux * math.sin(ang) + uy * math.cos(ang)))
    d = visible([a, (x - ux * gap, y - uy * gap)]) + visible([(x + ux * gap, y + uy * gap), b])
    for s in (-2.8, 2.8):
        cx, cy = x + ux * s, y + uy * s
        d += f'M{pt((cx - vx * 6.0, cy - vy * 6.0))}L{pt((cx + vx * 6.0, cy + vy * 6.0))}'
    return d


def render_link(ln, variant, col, silhouettes):
    """El enlace como lista de cero o un camino. col: el color de la variante. silhouettes: los volúmenes que lo tapan."""
    _, base, dark = tones(ln['hue'])
    lin = variant == 'lineas'
    w, points, style = ln['w'], ln['pts'], ln['style']
    if lin and w <= BAR:  # en lineas los enlaces pesaban 2,6 y los contornos 1,8: todo trazo normal entre los dos
        w = max(LINE_MIN, min(w, LINE_MAX))

    def visible(pts):
        return polylines_path(trim(pts, silhouettes) if lin else [pts])

    if style in DASHES:
        d = visible(points)
    elif style == 'tie':
        d = _tie(points, visible)
    elif style == 'double':
        d = _double(points, visible)
        w = LINE_MIN if lin else round(w * 0.62, 1)
    elif style == 'cut':
        d = _cut(points, visible)
    else:
        raise ValueError(style)
    if not d:
        return []
    cap = 'butt' if lin and style not in ('dotted', 'dashdot') else 'round'
    cls = f'class="ic-{ln["hue"]}" ' if lin else ''
    return [f'<path d="{d}" {cls}fill="none" stroke="{dark if lin else col(base)}" stroke-linecap="{cap}" stroke-linejoin="round" '
            f'stroke-width="{fmt(w)}"{DASHES.get(style, "")}/>']
