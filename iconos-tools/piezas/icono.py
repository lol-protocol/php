"""El icono: se arma una vez (ver construccion.Builder) y se dibuja en cada variante."""
import re

from catalogo import SCOPE_CLASS, VARIANTS

from .color import SHADOW, gray, theme_style
from .construccion import Builder
from .enlaces import render_link
from .geometria import fmt, polylines_path, trim
from .marcas import render_mark
from .volumenes import bbox, gray_shifts, render_filled, render_outline, silhouettes


def _group(cls, items):
    return [f'<g class="{cls}">', *[f'  {i}' for i in items], '</g>'] if items else []


def _defs(grads):
    """Las líneas de <defs> con los degradados {id: (color claro, color base, eje)}."""
    if not grads:
        return []
    lines = ['<defs>']
    for gid, (c0, c1, axis) in grads.items():
        x1, y1, x2, y2 = (fmt(v) for v in axis)
        lines += [f'  <linearGradient id="{gid}" x1="{x1}" y1="{y1}" x2="{x2}" y2="{y2}">',
                  f'    <stop offset="0" stop-color="{c0}"/>',
                  f'    <stop offset="1" stop-color="{c1}"/>',
                  '  </linearGradient>']
    return [*lines, '</defs>']


class Icon(Builder):
    def _shadow(self, col):
        x0, _, x1, y1 = bbox(self.solids)
        cx, cy = (x0 + x1) / 2, min(y1 + 2.4, 59.5)
        rx = max(8.0, min(22.0, (x1 - x0) * 0.46))
        return f'<ellipse cx="{fmt(cx)}" cy="{fmt(cy)}" rx="{fmt(rx)}" ry="2.6" fill="{col(SHADOW)}" opacity="0.14"/>'

    def _render_solids(self, variant):
        """(volúmenes dibujados, degradados que usan)."""
        if variant == 'lineas':
            return [render_outline(s) for s in self.solids], {}
        shifts = gray_shifts(self.solids) if variant == 'gris' else [0] * len(self.solids)
        drawn, grads = [], {}
        for solid, shift in zip(self.solids, shifts):
            text, gid, grad = render_filled(solid, self.stem, variant, shift)
            drawn.append(text)
            grads[gid] = grad
        return drawn, grads

    def _render_back(self, lin, col, sil):
        """Las marcas que van detrás de los volúmenes."""
        out = []
        for m in (m for m in self.marks if m['behind']):
            d = m['d']
            if lin and m['pts']:  # sin relleno, un volumen no tapa lo que tiene detrás: se oculta como en los enlaces
                d = polylines_path(trim(m['pts'], sil))
            if d:
                out.append(render_mark(m, lin, col, d))
        return out

    def _compose(self, variant):
        """(tonos usados, líneas del dibujo): lo que comparten el archivo suelto (`render`) y el <symbol> del sprite
        (`symbol`). Las líneas van sin sangría de base: quien las usa las coloca donde las necesita."""
        assert variant in VARIANTS
        lin = variant == 'lineas'
        col = gray if variant == 'gris' else (lambda c: c)
        sil = silhouettes(self.solids) if lin else []
        solids, grads = self._render_solids(variant)
        lines = _defs(grads)
        for cls, items in (('shadow', [] if lin else [self._shadow(col)]),
                           ('back', self._render_back(lin, col, sil)),
                           ('links', [text for ln in self.links for text in render_link(ln, variant, col, sil)]),
                           ('solids', solids),
                           ('marks', [render_mark(m, lin, col) for m in self.marks if not m['behind']])):
            lines += _group(cls, items)
        used = sorted(set(re.findall(r'class="ic-([a-z]+)"', ''.join(lines)))) if lin else []
        return used, lines

    def render(self, variant):
        used, body = self._compose(variant)
        scope = f' class="{SCOPE_CLASS}"' if used else ''
        lines = ['<?xml version="1.0" encoding="UTF-8"?>',
                 f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="64" height="64"{scope}>']
        lines += theme_style(used, '  ')
        lines += [f'  {line}' for line in body]
        lines.append('</svg>')
        return '\n'.join(lines) + '\n'

    def symbol(self, variant):
        """(tonos usados, texto) del icono como <symbol id="<nombre>"> para un sprite (ver `sprite`): mismo dibujo que
        `render`, sin <style>."""
        used, body = self._compose(variant)
        return used, '\n'.join([f'  <symbol id="{self.stem}" viewBox="0 0 64 64">', *[f'    {line}' for line in body], '  </symbol>'])


def sprite(icons, variant):
    """Todos los iconos de un set, en una variante, como un solo SVG de <symbol> (uno por icono, con su nombre de id)
    para pintarlos con <use href="sprite.svg#nombre">. En `lineas` lleva un solo <style> con la unión de los tonos."""
    parts = [(hues, text) for _, hues, text in sorted((i.stem, *i.symbol(variant)) for i in icons)]
    used = sorted({h for hues, _ in parts for h in hues})
    scope = f' class="{SCOPE_CLASS}"' if used else ''
    lines = ['<?xml version="1.0" encoding="UTF-8"?>', f'<svg xmlns="http://www.w3.org/2000/svg"{scope}>']
    lines += theme_style(used, '  ')
    lines += [text for _, text in parts]
    lines.append('</svg>')
    return '\n'.join(lines) + '\n'
