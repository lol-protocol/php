"""Con qué se arma un icono: volúmenes, enlaces y marcas. Cada método devuelve el icono, para encadenarlos."""
from .geometria import arc_path, circle_path, fmt, pt, unit


class Builder:
    def __init__(self, stem):
        self.stem = stem
        self.links, self.solids, self.marks = [], [], []

    def solid(self, shape, hue, d=3.2, depth=None, op=1.0):
        self.solids.append(dict(shape=shape, hue=hue, d=d, depth=depth, op=op))
        return self

    def link(self, pts, style='line', hue='slate', w=2.6):
        pts = [(float(x), float(y)) for x, y in pts]
        distinct = [p for i, p in enumerate(pts) if i == 0 or p != pts[i - 1]]  # un punto repetido no dibuja nada
        self.links.append(dict(pts=distinct if len(distinct) > 1 else pts, style=style, hue=hue, w=w))
        return self

    def mark(self, d, filled=False, tone='white', ink='ink', w=2.4, op=1.0, dash=None, behind=False, pts=None, hue=None):
        """hue: un solo color, para tone e ink a la vez.
        behind: la marca va detrás de los volúmenes (un contorno de referencia, no un detalle sobre uno).
        pts: sus puntos, si es una polilínea, para ocultar en lineas lo que tapa un volumen."""
        if hue:
            tone = ink = hue
        self.marks.append(dict(d=d, filled=filled, tone=tone, ink=ink, w=w, op=op, dash=dash, behind=behind, pts=pts))
        return self

    def poly(self, points, close=False, **kw):
        pts = [(float(x), float(y)) for x, y in points]
        return self.mark('M' + 'L'.join(pt(p) for p in pts) + ('Z' if close else ''), pts=pts + pts[:1] if close else pts, **kw)

    def dot(self, x, y, r, **kw):
        return self.mark(circle_path(x, y, r), filled=True, **kw)

    def ring(self, x, y, r, **kw):
        return self.mark(circle_path(x, y, r), **kw)

    def line(self, x1, y1, x2, y2, **kw):
        return self.mark(f'M{fmt(x1)} {fmt(y1)}L{fmt(x2)} {fmt(y2)}', **kw)

    def path(self, d, **kw):
        """@deprecated Sin uso desde que se comprobó (2026-10-25): ningún icono la llama, y mark() hace lo mismo.
        Se conserva como referencia, no se borra (regla de CLAUDE.md)."""
        return self.mark(d, **kw)

    def plus(self, x, y, s, **kw):
        return self.mark(f'M{fmt(x - s)} {fmt(y)}H{fmt(x + s)}M{fmt(x)} {fmt(y - s)}V{fmt(y + s)}', **kw)

    def cross(self, x, y, s, **kw):
        return self.mark(f'M{fmt(x - s)} {fmt(y - s)}L{fmt(x + s)} {fmt(y + s)}M{fmt(x + s)} {fmt(y - s)}L{fmt(x - s)} {fmt(y + s)}', **kw)

    def check(self, x, y, s, **kw):
        return self.mark(f'M{fmt(x - s)} {fmt(y + 0.05 * s)}L{fmt(x - 0.3 * s)} {fmt(y + 0.7 * s)}L{fmt(x + s)} {fmt(y - 0.7 * s)}', **kw)

    def bars(self, x, y, widths, gap, **kw):
        return self.mark(''.join(f'M{fmt(x)} {fmt(y + i * gap)}h{fmt(w)}' for i, w in enumerate(widths)), **kw)

    def arc(self, x, y, r, a0, a1, **kw):
        return self.mark(arc_path(x, y, r, a0, a1), **kw)

    def arrow(self, x1, y1, x2, y2, head=4.0, **kw):
        ux, uy = unit((x2 - x1, y2 - y1))
        px, py = -uy, ux
        h = head
        d = (f'M{fmt(x1)} {fmt(y1)}L{fmt(x2)} {fmt(y2)}'
             f'M{fmt(x2 - ux * h + px * h * 0.8)} {fmt(y2 - uy * h + py * h * 0.8)}L{fmt(x2)} {fmt(y2)}'
             f'L{fmt(x2 - ux * h - px * h * 0.8)} {fmt(y2 - uy * h - py * h * 0.8)}')
        return self.mark(d, **kw)
