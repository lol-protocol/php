"""El contorno de una forma convexa arrastrada: la pared de la extrusión."""
import math

from .geometria import fmt, pt


def arc_ends(c, r, a0, a1):
    return ((c[0] + r * math.cos(a0), c[1] + r * math.sin(a0)),
            (c[0] + r * math.cos(a1), c[1] + r * math.sin(a1)))


def _ends(el):
    return (el[1], el[2]) if el[0] == 'L' else arc_ends(*el[1:])


def _split_arc(c, r, a0, a1, phi):
    """Parte un arco donde su normal es perpendicular a la extrusión: ahí la pared cambia de cara."""
    ts = [0.0, 1.0]
    for target in (phi + math.pi / 2, phi - math.pi / 2):
        for k in range(-3, 4):
            t = (target + 2 * math.pi * k - a0) / (a1 - a0)
            if 1e-9 < t < 1 - 1e-9:
                ts.append(t)
    ts = sorted(set(round(t, 9) for t in ts))
    return [('A', c, r, a0 + (a1 - a0) * u, a0 + (a1 - a0) * v) for u, v in zip(ts, ts[1:])]


def _faces_light(el, e):
    """True si el tramo mira hacia donde se extruye (su normal exterior tiene componente a favor de e)."""
    if el[0] == 'L':
        n = el[3]
    else:
        mid = (el[3] + el[4]) / 2
        n = (math.cos(mid), math.sin(mid))
    return n[0] * e[0] + n[1] * e[1] > 1e-9


def _emit(el, dx, dy):
    end = _ends(el)[1]
    end = (end[0] + dx, end[1] + dy)
    if el[0] == 'L':
        return f'L{pt(end)}'
    r = fmt(el[2])
    return f'A{r} {r} 0 {1 if abs(el[4] - el[3]) > math.pi else 0} {1 if el[4] > el[3] else 0} {pt(end)}'


def exact_sweep(outline, ex, ey, inset=0.0):
    """Contorno de una forma convexa arrastrada (ex, ey), con las mismas líneas y arcos de la forma.

    outline: tramos en orden, ('L', p, q, normal_exterior) o ('A', centro, radio, a0, a1). El contorno
    resultante sigue el original en la parte que mira contra la extrusión, la copia desplazada en la que mira
    a favor, y dos tramos paralelos a (ex, ey) que las unen. None si la forma no es convexa.

    inset: cuánto se adelanta, a lo largo de la extrusión, la parte que sigue al contorno original. Así ese
    borde queda tapado por la cara frontal y no asoma como una línea fina en su borde antialiasado.
    """
    phi = math.atan2(ey, ex)
    length = math.hypot(ex, ey)
    ox, oy = (ex / length * inset, ey / length * inset) if length else (0.0, 0.0)
    pieces = []
    for el in outline:
        pieces += _split_arc(*el[1:], phi) if el[0] == 'A' else [el]
    flags = [_faces_light(p, (ex, ey)) for p in pieces]
    start = next((i for i, f in enumerate(flags) if f and not flags[i - 1]), None)
    if start is None:
        return None
    pieces, flags = pieces[start:] + pieces[:start], flags[start:] + flags[:start]
    k = flags.index(False)
    if not all(flags[:k]) or any(flags[k:]):
        return None
    first = _ends(pieces[0])[0]
    d = f'M{pt((first[0] + ex, first[1] + ey))}'
    d += ''.join(_emit(p, ex, ey) for p in pieces[:k])
    last = _ends(pieces[k - 1])[1]
    d += f'L{pt((last[0] + ox, last[1] + oy))}'
    d += ''.join(_emit(p, ox, oy) for p in pieces[k:])
    return d + 'Z'


def outline_from(corners, orient):
    """Une las esquinas [(inicio, fin, arco o None)] con rectas. orient: +1 si el recorrido gira a la derecha."""
    out = []
    for i, (_, end, arc) in enumerate(corners):
        if arc:
            out.append(('A',) + arc)
        nxt = corners[(i + 1) % len(corners)][0]
        dx, dy = nxt[0] - end[0], nxt[1] - end[1]
        length = math.hypot(dx, dy)
        if length > 1e-9:
            out.append(('L', end, nxt, (orient * dy / length, -orient * dx / length)))
    return out
