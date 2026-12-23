"""Las formas de los volúmenes: disco, bloque y polígono de esquinas redondeadas."""
import math

from .barrido import arc_ends, exact_sweep, outline_from
from .geometria import fmt, hull, poly_path, pt, unit


class Shape:
    convex = True
    rot = 0

    def light_axis(self):
        """Eje del degradado de la cara en unidades de su caja: de arriba a la izquierda a abajo a la derecha.

        Una forma girada arrastra su degradado al girar, y un rombo quedaba iluminado de arriba a abajo mientras
        discos y cuadrados lo estaban en diagonal: el eje se gira de vuelta para que la luz sea la misma."""
        phi = math.radians(45 - self.rot)
        c, s = math.cos(phi), math.sin(phi)
        half = 0.5 / max(abs(c), abs(s))
        return (0.5 - half * c, 0.5 - half * s, 0.5 + half * c, 0.5 + half * s)

    def outline(self):
        """Tramos exactos del contorno (ver exact_sweep), o None si la forma no los da."""
        return None

    def sweep(self, ex, ey, inset=0.0):
        outline = self.outline()
        d = exact_sweep(outline, ex, ey, inset) if outline else None
        if d:
            return d
        pts = self.pts()
        return poly_path(hull(pts + [(x + ex, y + ey) for x, y in pts]))


class Disc(Shape):
    def __init__(self, cx, cy, r):
        self.cx, self.cy, self.r = cx, cy, r

    def pts(self, k=36):
        return [(self.cx + self.r * math.cos(2 * math.pi * i / k),
                 self.cy + self.r * math.sin(2 * math.pi * i / k)) for i in range(k)]

    def front(self, attrs):
        return f'<circle cx="{fmt(self.cx)}" cy="{fmt(self.cy)}" r="{fmt(self.r)}" {attrs}/>'

    def sweep(self, ex, ey, inset=0.0):
        length = math.hypot(ex, ey)
        if length < 1e-6:
            return None
        ux, uy = ex / length, ey / length
        nx, ny = -uy, ux
        r = self.r
        x0, y0 = self.cx + ux * inset, self.cy + uy * inset
        a = (x0 + r * nx, y0 + r * ny)
        b = (self.cx + ex + r * nx, self.cy + ey + r * ny)
        c = (self.cx + ex - r * nx, self.cy + ey - r * ny)
        d = (x0 - r * nx, y0 - r * ny)
        rr = fmt(r)
        return f'M{pt(a)}L{pt(b)}A{rr} {rr} 0 0 0 {pt(c)}L{pt(d)}A{rr} {rr} 0 0 0 {pt(a)}Z'


class Block(Shape):
    """Rectangulo con esquinas redondeadas y giro opcional alrededor de su centro."""

    def __init__(self, x, y, w, h, r=3, rot=0):
        self.x, self.y, self.w, self.h, self.r, self.rot = x, y, w, h, r, rot

    def _rot(self, p):
        if not self.rot:
            return p
        cx, cy = self.x + self.w / 2, self.y + self.h / 2
        c, s = math.cos(math.radians(self.rot)), math.sin(math.radians(self.rot))
        dx, dy = p[0] - cx, p[1] - cy
        return (cx + dx * c - dy * s, cy + dx * s + dy * c)

    def _radius(self):
        return min(self.r, self.w / 2, self.h / 2)

    def _corners(self):
        """(centro x, centro y, grado donde empieza el arco) de cada esquina, desde la de arriba a la izquierda."""
        r, x, y, w, h = self._radius(), self.x, self.y, self.w, self.h
        return ((x + r, y + r, 180), (x + w - r, y + r, 270), (x + w - r, y + h - r, 0), (x + r, y + h - r, 90))

    def pts(self, k=6):
        r = self._radius()
        out = []
        for cx, cy, a0 in self._corners():
            for i in range(k + 1):
                a = math.radians(a0 + 90 * i / k)
                out.append((cx + r * math.cos(a), cy + r * math.sin(a)))
        return [self._rot(p) for p in out]

    def outline(self):
        r = self._radius()
        corners = []
        for cx, cy, deg in self._corners():
            c = self._rot((cx, cy))
            if r < 1e-9:
                corners.append((c, c, None))
                continue
            a0 = math.radians(deg + self.rot)
            arc = (c, r, a0, a0 + math.pi / 2)
            start, end = arc_ends(*arc)
            corners.append((start, end, arc))
        return outline_from(corners, 1)

    def front(self, attrs):
        r = self._radius()
        tr = ''
        if self.rot:
            tr = f' transform="rotate({fmt(self.rot)} {fmt(self.x + self.w / 2)} {fmt(self.y + self.h / 2)})"'
        return (f'<rect x="{fmt(self.x)}" y="{fmt(self.y)}" width="{fmt(self.w)}" height="{fmt(self.h)}" '
                f'rx="{fmt(r)}"{tr} {attrs}/>')


class RPoly(Shape):
    """Poligono con esquinas redondeadas (triangulos, estrellas, flechas)."""

    def __init__(self, points, r=1.5):
        self.p = [(float(x), float(y)) for x, y in points]
        self.r = r
        self.corners = self._corners()
        self.convex = len(hull(self.p)) == len(self.p)

    def sweep(self, ex, ey, inset=0.0):
        if self.convex:
            return super().sweep(ex, ey, inset)
        return RPoly([(x + ex, y + ey) for x, y in self.p], self.r).path()

    def _corners(self):
        n, out = len(self.p), []
        for i in range(n):
            v, a, b = self.p[i], self.p[i - 1], self.p[(i + 1) % n]
            u1 = unit((a[0] - v[0], a[1] - v[1]))
            u2 = unit((b[0] - v[0], b[1] - v[1]))
            theta = math.acos(max(-1.0, min(1.0, u1[0] * u2[0] + u1[1] * u2[1])))
            if theta < 1e-3 or abs(theta - math.pi) < 1e-3:
                out.append((v, v, v, 0.0, 0))
                continue
            t = self.r / math.tan(theta / 2)
            t = min(t, 0.45 * math.hypot(a[0] - v[0], a[1] - v[1]), 0.45 * math.hypot(b[0] - v[0], b[1] - v[1]))
            r_eff = t * math.tan(theta / 2)
            s = (v[0] + u1[0] * t, v[1] + u1[1] * t)
            e = (v[0] + u2[0] * t, v[1] + u2[1] * t)
            cross = (v[0] - a[0]) * (b[1] - v[1]) - (v[1] - a[1]) * (b[0] - v[0])
            bis = unit((u1[0] + u2[0], u1[1] + u2[1]))
            dist = r_eff / math.sin(theta / 2)
            c = (v[0] + bis[0] * dist, v[1] + bis[1] * dist)
            out.append((s, e, c, r_eff, 1 if cross > 0 else 0))
        return out

    @staticmethod
    def _turn(start, end, center):
        """(ángulo donde empieza el arco de una esquina, cuánto gira hasta el final)."""
        a0 = math.atan2(start[1] - center[1], start[0] - center[0])
        a1 = math.atan2(end[1] - center[1], end[0] - center[0])
        return a0, (a1 - a0 + math.pi) % (2 * math.pi) - math.pi

    def outline(self):
        if not self.convex:
            return None
        area = sum(a[0] * b[1] - b[0] * a[1] for a, b in zip(self.p, self.p[1:] + self.p[:1]))
        corners = []
        for s, e, c, r, _ in self.corners:
            if not r:
                corners.append((s, e, None))
                continue
            a0, da = self._turn(s, e, c)
            corners.append((s, e, (c, r, a0, a0 + da)))
        return outline_from(corners, 1 if area > 0 else -1)

    def path(self):
        d = ''
        for i, (s, e, _, r, sweep) in enumerate(self.corners):
            d += ('M' if i == 0 else 'L') + pt(s)
            if r:
                d += f'A{fmt(r)} {fmt(r)} 0 0 {sweep} {pt(e)}'
        return d + 'Z'

    def pts(self, k=6):
        out = []
        for s, e, c, r, _ in self.corners:
            if not r:
                out.append(s)
                continue
            a0, da = self._turn(s, e, c)
            for i in range(k + 1):
                a = a0 + da * i / k
                out.append((c[0] + r * math.cos(a), c[1] + r * math.sin(a)))
        return out

    def front(self, attrs):
        return f'<path d="{self.path()}" {attrs}/>'
