"""Los volúmenes de un icono: su extrusión, su silueta y su cara, y los grises que los separan."""
import math

from .color import BASE, gray, gray_level, tones
from .geometria import fmt, hull

LIGHT = (0.6, 0.8)  # direccion de la extrusion: abajo a la derecha
INSET = 0.3  # cuanto se mete el borde trasero de la extrusion bajo la cara frontal (ver exact_sweep)
LINE_MIN, LINE_MAX = 1.8, 2.2  # grosor en lineas: el contorno de un volumen es LINE_MIN; marcas y enlaces, entre los dos
GRAY_GAP = 20  # minimo de gris (de 255) entre dos volumenes de tonos distintos que se tocan, en la variante gris


def extrusion(solid):
    """Cuánto se desplaza la cara trasera de un volumen: (x, y)."""
    return LIGHT[0] * solid['d'], LIGHT[1] * solid['d']


def _swept_points(solid):
    """Los puntos de la cara frontal y los de la trasera."""
    ex, ey = extrusion(solid)
    pts = solid['shape'].pts()
    return pts + [(x + ex, y + ey) for x, y in pts]


def _bounds(points):
    xs, ys = zip(*points)
    return min(xs), min(ys), max(xs), max(ys)


def bbox(solids):
    """La caja de todos los volúmenes con su extrusión; el centro del lienzo si no hay ninguno."""
    return _bounds([p for s in solids for p in _swept_points(s)]) if solids else (16, 16, 48, 48)


def silhouettes(solids):
    return [hull(_swept_points(s) if s['d'] > 0 else s['shape'].pts()) for s in solids]


def _box(solid):
    """Caja del volumen con su extrusion, algo ensanchada para que cuenten los que solo se rozan."""
    x0, y0, x1, y1 = _bounds(_swept_points(solid))
    return x0 - 0.5, y0 - 0.5, x1 + 0.5, y1 + 0.5


def _touch(a, b):
    return not (a[2] <= b[0] or b[2] <= a[0] or a[3] <= b[1] or b[3] <= a[1])


def gray_shifts(solids):
    """Cuanto aclarar u oscurecer cada volumen en la variante gris para que no se funda con otro que toca.

    Los tonos de la paleta se reparten bien en color pero mal en luminosidad: siete caen en 11 niveles de gris.
    Dos volumenes que se tocan y son de tonos distintos se separan al menos GRAY_GAP; cede el de delante."""
    shifts, grays, boxes = [], [], []
    for s in solids:
        level, box = gray_level(BASE[s['hue']]), _box(s)
        others = [grays[j] for j, o in enumerate(solids[:len(grays)])
                  if o['hue'] != s['hue'] and _touch(box, boxes[j])]
        shift = 0
        if others and min(abs(level - g) for g in others) < GRAY_GAP:
            away = 1 if level >= min(others, key=lambda g: abs(level - g)) else -1  # alejarse del vecino mas cercano
            for k in range(1, 256):
                ok = [c for c in (away * k, -away * k) if 30 <= level + c <= 215 and all(abs(level + c - g) >= GRAY_GAP for g in others)]
                if ok:
                    shift = ok[0]
                    break
        shifts.append(shift)
        grays.append(level + shift)
        boxes.append(box)
    return shifts


def render_outline(solid):
    """El volumen en la variante lineas: el contorno de su pared, si se puede dibujar, y el de su cara."""
    shape, attrs = solid['shape'], f'fill="none" stroke-width="{fmt(LINE_MIN)}" stroke-linejoin="round"'
    wall = shape.sweep(*extrusion(solid), 0.0) if solid['d'] > 0 and shape.convex else None
    parts = [f'<path d="{wall}" {attrs}/>'] if wall else []
    return f'<g class="ic-{solid["hue"]}" stroke="{tones(solid["hue"])[2]}">' + ''.join([*parts, shape.front(attrs)]) + '</g>'


def render_filled(solid, stem, variant, shift):
    """El volumen en color o en gris: (dibujo, id de su degradado, (color claro, color base, eje)).

    shift: cuánto se aclara u oscurece en gris (ver gray_shifts)."""
    shape, hue = solid['shape'], solid['hue']
    hi, base, dark = (gray(c, shift) if variant == 'gris' else c for c in tones(hue))
    parts = []
    if solid['d'] > 0:
        ex, ey = extrusion(solid)
        wall = shape.sweep(ex, ey, min(INSET, math.hypot(ex, ey) / 3))
        if solid['depth']:
            dark = tones(solid['depth'])[1]
            dark = gray(dark, shift) if variant == 'gris' else dark
        if wall:
            parts.append(f'<path d="{wall}" fill="{dark}"/>')
    turn = f'_r{fmt(shape.rot)}'.replace('-', 'm').replace('.', 'p') if shape.rot else ''
    moved = f'_{"m" if shift < 0 else "p"}{abs(shift)}' if shift else ''
    gid = f'grad_{stem}_{hue}{turn}{"_g" if variant == "gris" else ""}{moved}'
    op = f' opacity="{fmt(solid["op"])}"' if solid['op'] != 1 else ''
    parts.append(shape.front(f'fill="url(#{gid})"{op}'))
    return '<g>' + ''.join(parts) + '</g>', gid, (hi, base, shape.light_axis())
