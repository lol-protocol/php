"""Los nodos y los diagramas de parentesco: una rejilla de nodos (col, fila) y los enlaces entre ellos."""
import math
from contextlib import contextmanager

from lib import Block, Disc, Icon

KIND = {'m': 'sq', 'f': 'ci', 'u': 'di'}
ROLE = {'self': 'ink', 'rel': 'orange', 'other': 'mist', 'rel2': 'amber'}


def arc_pts(cx, cy, r, a0, a1, n=48):
    return [(cx + r * math.cos(math.radians(a0 + (a1 - a0) * i / n)),
             cy + r * math.sin(math.radians(a0 + (a1 - a0) * i / n))) for i in range(n + 1)]


def bezier_pts(p0, p1, p2, p3, n=40):
    out = []
    for i in range(n + 1):
        t = i / n
        u = 1 - t
        out.append((u ** 3 * p0[0] + 3 * u * u * t * p1[0] + 3 * u * t * t * p2[0] + t ** 3 * p3[0],
                    u ** 3 * p0[1] + 3 * u * u * t * p1[1] + 3 * u * t * t * p2[1] + t ** 3 * p3[1]))
    return out


def node(ic, kind, x, y, role='other', r=6.0, d=None):
    d = max(1.8, min(3.2, 0.42 * r)) if d is None else d
    if kind == 'sq':
        shape = Block(x - r, y - r, 2 * r, 2 * r, r=r * 0.18)
    elif kind == 'ci':
        shape = Disc(x, y, r * 1.0)
    else:
        s = r * 1.46
        shape = Block(x - s / 2, y - s / 2, s, s, r=r * 0.22, rot=45)
    ic.solid(shape, ROLE[role], d=d)
    if role == 'self':
        ic.dot(x, y, max(1.6, r * 0.34))


def _parent_to_child(ps, pc):
    """Los puntos del trazo del punto de los padres al hijo: recto si están alineados, y si no, bajando, cruzando y bajando."""
    if abs(ps[0] - pc[0]) < 0.5:
        return [ps, pc]
    ym = ps[1] + 0.5 * (pc[1] - ps[1])
    return [ps, (ps[0], ym), (pc[0], ym), pc]


def _draw_mark(ic, mark, mx, my, k):
    """La marca (anillo, flecha, punto o cuadrado) de una filiación, centrada en (mx, my) y a escala k."""
    if mark == 'ring':
        ic.ring(mx, my, 3.6 * k, hue='orange', w=2.4 * k ** 0.5)
    elif mark == 'arrow':
        ic.poly([(mx - 3.4 * k, my - 2 * k), (mx, my + 2.2 * k), (mx + 3.4 * k, my - 2 * k)], hue='orange', w=2.6 * k ** 0.5)
    elif mark == 'dot':
        ic.dot(mx, my, 3.0 * k, hue='orange')
    elif mark == 'square':
        ic.poly([(mx - 3.6 * k, my - 3.6 * k), (mx + 3.6 * k, my - 3.6 * k), (mx + 3.6 * k, my + 3.6 * k), (mx - 3.6 * k, my + 3.6 * k)], True,
                filled=True, hue='orange', w=2.2)


class Scene:
    """Diagrama de parentesco: nodos en una rejilla (col, fila) y enlaces entre ellos."""

    def __init__(self, stem, r=None, w=40.0, h=40.0, mark=1.0):
        self.stem, self.r, self.w, self.h, self.mark = stem, r, w, h, mark
        self.nodes, self.edges, self.decor = {}, [], []

    def n(self, name, kind, col, row, role='other', size=None):
        self.nodes[name] = dict(kind=KIND.get(kind, kind), col=col, row=row, role=role, size=size)
        return self

    def couple(self, a, b, style='double'):
        self.edges.append(('couple', a, b, style))
        return self

    def desc(self, parents, child, style='line', mark=None):
        self.edges.append(('desc', parents, child, style, mark))
        return self

    def line(self, a, b, style='line'):
        self.edges.append(('line', a, b, style))
        return self

    def build(self):
        ic = Icon(self.stem)
        cols = [v['col'] for v in self.nodes.values()]
        rows = [v['row'] for v in self.nodes.values()]
        cmin, cmax, rmin, rmax = min(cols), max(cols), min(rows), max(rows)
        span_c, span_r = cmax - cmin, rmax - rmin
        sx = min(28.0, self.w / span_c) if span_c else 0.0
        sy = min(34.0, self.h / span_r) if span_r else 0.0
        cands = [8.0]
        if span_c:
            cands.append(0.34 * sx)
        if span_r:
            cands.append(0.34 * sy)
        r = self.r or max(4.4, min(cands))
        x0, y0 = 31 - span_c * sx / 2, 30.5 - span_r * sy / 2
        pos = {k: (x0 + (v['col'] - cmin) * sx, y0 + (v['row'] - rmin) * sy) for k, v in self.nodes.items()}

        def at(ref):
            if isinstance(ref, tuple):
                (ax, ay), (bx, by) = pos[ref[0]], pos[ref[1]]
                return ((ax + bx) / 2, (ay + by) / 2)
            return pos[ref]

        marks = []
        for e in self.edges:
            if e[0] == 'couple':
                ic.link([pos[e[1]], pos[e[2]]], e[3])
            elif e[0] == 'line':
                ic.link([at(e[1]), at(e[2])], e[3])
            else:
                _, parents, child, style, mark = e
                ps, pc = at(parents), pos[child]
                pts = _parent_to_child(ps, pc)
                ic.link(pts, style)
                if mark:
                    marks.append((mark, pts, pc, ps))
        for k, v in self.nodes.items():
            node(ic, v['kind'], pos[k][0], pos[k][1], v['role'], r=v['size'] or r)
        for mark, pts, pc, ps in marks:
            # marca sobre el tramo vertical final, entre el nudo y el hijo
            mx, my = pc[0], (pc[1] + (pts[-2][1] if len(pts) > 2 else ps[1])) / 2
            _draw_mark(ic, mark, mx, my, self.mark)
        for fn in self.decor:
            fn(ic, pos, r)
        return ic


def scenes(reg):
    """El `scene` de un módulo: `with scene(nombre) as s:` arma un diagrama y, al salir del bloque, lo dibuja y lo registra."""
    @contextmanager
    def scene(stem, **kw):
        s = Scene(stem, **kw)
        yield s
        reg(s.build())

    return scene


def by_gender(names):
    """[(nombre, género)] de los tres nombres de un parentesco: masculino, femenino y sin género."""
    return list(zip(names.split(), 'mfu', strict=True))


def wedding_rings(ic, y, r=5.2, w=2.6):
    """Los dos anillos de un matrimonio, a la altura y."""
    for x in (27.5, 34.5):
        ic.ring(x, y, r, hue='orange', w=w)
