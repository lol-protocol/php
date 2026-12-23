"""La paleta, y los colores de cada variante."""
from catalogo import SCOPE_CLASS

BASE = {
    'mist': '#CBD5E1', 'slate': '#94A3B8', 'ink': '#475569', 'night': '#1E293B',
    'indigo': '#4F46E5', 'blue': '#2563EB', 'sky': '#0284C7', 'teal': '#0D9488',
    'green': '#16A34A', 'lime': '#65A30D', 'amber': '#D97706', 'orange': '#EA580C',
    'red': '#DC2626', 'rose': '#E11D48', 'pink': '#DB2777', 'violet': '#7C3AED',
    'brown': '#92613A', 'paper': '#FEF3C7',
}
SHADOW = '#0F172A'


def _rgb(h):
    h = h.lstrip('#')
    return tuple(int(h[i:i + 2], 16) for i in (0, 2, 4))


def _hex(rgb):
    return '#%02X%02X%02X' % tuple(max(0, min(255, round(v))) for v in rgb)


def mix(a, b, t):
    return _hex(tuple(x + (y - x) * t for x, y in zip(_rgb(a), _rgb(b))))


def gray_level(c):
    r, g, b = _rgb(c)
    return round(0.299 * r + 0.587 * g + 0.114 * b)


def gray(c, shift=0):
    y = max(0, min(255, gray_level(c) + shift))
    return '#%02X%02X%02X' % (y, y, y)


def tones(hue):
    base = BASE[hue]
    return mix(base, '#FFFFFF', 0.32), base, mix(base, '#000000', 0.42)


def theme_style(hues, indent=''):
    """Líneas del <style> que deja cambiar el color de cada tono de `lineas` con --ic-<tono>; vacío si no hay tonos."""
    if not hues:
        return []
    # dentro de @supports: un renderizador sin variables CSS (resvg...) se salta el bloque entero y deja los
    # colores del atributo stroke; en un navegador la pagina puede sobrescribir --ic-<tono>. Las reglas van
    # acotadas a la clase de la raiz: un <style> en linea vale para todo el documento
    rules = [f'    .{SCOPE_CLASS} .ic-{h}{{stroke:var(--ic-{h},{tones(h)[2]})}}' for h in hues]
    return [f'{indent}{line}' for line in ['<style>', '  @supports (--a:0){', *rules, '  }', '</style>']]
