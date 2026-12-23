"""Las marcas: los trazos y puntos que van sobre los volúmenes, o detrás."""
from .color import BASE, tones
from .geometria import fmt
from .volumenes import LINE_MAX, LINE_MIN


def render_mark(m, lin, col, d=None):
    """La marca como un camino. d: su camino, si no es el suyo entero (ver Icon._render_back)."""
    if lin:
        hue = m['tone'] if m['tone'] in BASE else m['ink']
        w = LINE_MIN if m['filled'] else max(LINE_MIN, min(m['w'], LINE_MAX))
        attrs = (f'class="ic-{hue}" fill="none" stroke="{tones(hue)[2]}" stroke-width="{fmt(w)}" '
                 'stroke-linecap="round" stroke-linejoin="round"')
    else:
        if m['tone'] == 'white':
            c = '#FFFFFF'
        elif m['tone'].startswith('#'):
            c = m['tone']
        else:
            c = BASE[m['tone']]
        c = col(c)
        if m['filled']:
            attrs = f'fill="{c}"'
        else:
            attrs = f'fill="none" stroke="{c}" stroke-width="{fmt(m["w"])}" stroke-linecap="round" stroke-linejoin="round"'
    if m['dash'] and not m['filled']:
        attrs += f' stroke-dasharray="{m["dash"]}"'
    if m['op'] != 1:
        attrs += f' opacity="{fmt(m["op"])}"'
    return f'<path d="{d or m["d"]}" {attrs}/>'
