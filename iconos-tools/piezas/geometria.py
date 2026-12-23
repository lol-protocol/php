"""Números, puntos y caminos SVG; envolvente convexa y polilíneas."""
import math


def fmt(v):
    s = f'{v:.2f}'.rstrip('0').rstrip('.')
    return '0' if s in ('-0', '') else s


def pt(p):
    return f'{fmt(p[0])} {fmt(p[1])}'


def unit(v):
    n = math.hypot(*v) or 1.0
    return (v[0] / n, v[1] / n)


def hull(points):
    pts = sorted({(round(x, 3), round(y, 3)) for x, y in points})
    if len(pts) <= 2:
        return pts

    def cross(o, a, b):
        return (a[0] - o[0]) * (b[1] - o[1]) - (a[1] - o[1]) * (b[0] - o[0])

    lower, upper = [], []
    for p in pts:
        while len(lower) >= 2 and cross(lower[-2], lower[-1], p) <= 0:
            lower.pop()
        lower.append(p)
    for p in reversed(pts):
        while len(upper) >= 2 and cross(upper[-2], upper[-1], p) <= 0:
            upper.pop()
        upper.append(p)
    return lower[:-1] + upper[:-1]


def in_convex(poly, p):
    pos = neg = False
    for i in range(len(poly)):
        a, b = poly[i], poly[(i + 1) % len(poly)]
        c = (b[0] - a[0]) * (p[1] - a[1]) - (b[1] - a[1]) * (p[0] - a[0])
        pos = pos or c > 1e-9
        neg = neg or c < -1e-9
        if pos and neg:
            return False
    return True


def poly_path(points):
    return 'M' + 'L'.join(pt(p) for p in points) + 'Z'


def polylines_path(polylines):
    """Varias polilíneas abiertas en un solo camino."""
    return ''.join('M' + 'L'.join(pt(p) for p in points) for points in polylines)


def circle_path(x, y, r):
    return f'M{fmt(x - r)} {fmt(y)}a{fmt(r)} {fmt(r)} 0 1 0 {fmt(2 * r)} 0a{fmt(r)} {fmt(r)} 0 1 0 {fmt(-2 * r)} 0Z'


def arc_path(x, y, r, a0, a1):
    p0 = (x + r * math.cos(math.radians(a0)), y + r * math.sin(math.radians(a0)))
    p1 = (x + r * math.cos(math.radians(a1)), y + r * math.sin(math.radians(a1)))
    large = 1 if (a1 - a0) % 360 > 180 else 0
    return f'M{pt(p0)}A{fmt(r)} {fmt(r)} 0 {large} 1 {pt(p1)}'


def trim(points, sil):
    """Partes de la polilinea que quedan fuera de todas las siluetas (linea oculta)."""
    segs = list(zip(points, points[1:]))
    lens = [math.hypot(b[0] - a[0], b[1] - a[1]) for a, b in segs]
    total = sum(lens)
    if total < 1e-6:
        return []

    def at(s):
        acc = 0.0
        for (a, b), length in zip(segs, lens):
            if s <= acc + length or (a, b) == segs[-1]:
                t = 0 if length == 0 else min(1.0, (s - acc) / length)
                return (a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t)
            acc += length

    n = max(2, int(total / 0.25))
    vis = [not any(in_convex(poly, at(total * i / n)) for poly in sil) for i in range(n + 1)]
    out, i = [], 0
    while i <= n:
        if not vis[i]:
            i += 1
            continue
        j = i
        while j + 1 <= n and vis[j + 1]:
            j += 1
        s0, s1 = total * i / n, total * j / n
        pl, acc = [at(s0)], 0.0
        for (a, b), length in zip(segs, lens):
            acc += length
            if s0 + 1e-6 < acc < s1 - 1e-6:
                pl.append(b)
        pl.append(at(s1))
        if s1 - s0 > 0.6:
            out.append(pl)
        i = j + 1
    return out
