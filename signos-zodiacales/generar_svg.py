"""Dibujo de las constelaciones."""
import hashlib
from generar_exportar import publicos


def ilustraciones(signo):
    """(nombre de archivo, signo a dibujar) del signo y de cada variante por idioma (aries, conejo-vi…)."""
    yield signo["id"], signo
    for codigo, variante in sorted(signo.get("variantes", {}).items()):
        ident = f"{signo['id']}-{codigo}"
        yield ident, {**signo, "id": ident, "figura": variante["figura"], "constelacion": variante["constelacion"]}


def archivo_svg(signo, codigo):
    """Nombre del SVG que corresponde a un signo en un idioma (con su variante, si tiene)."""
    return f"{signo['id']}-{codigo}" if codigo in signo.get("variantes", {}) else signo["id"]


def numeros(semilla):
    """Números en [0, 1) que dependen solo de la semilla, no de la versión de Python.

    Cada número sale de SHA-256(semilla:n). random.Random no garantiza la misma secuencia entre
    versiones, y entonces --comprobar fallaría en la CI sin que nadie haya tocado nada.
    """
    n = 0
    while True:
        resumen = hashlib.sha256(f"{semilla}:{n}".encode("utf-8")).digest()
        yield int.from_bytes(resumen[:8], "big") / 2**64
        n += 1


def entre(azar, minimo, maximo):
    return minimo + next(azar) * (maximo - minimo)


def _figura_y_estrellas(signo, color_figura, color_lineas, color_estrellas, radios, filtro=""):
    estrellas = signo["constelacion"]["estrellas"]
    partes = [
        f'  <g fill="none" stroke="{color_figura}" stroke-opacity="0.7" '
        'stroke-width="1.1" stroke-linecap="round" stroke-linejoin="round">'
    ]
    for d in signo["figura"]:
        # Solo los trazos cerrados (terminan en Z) llevan relleno; uno abierto se rellenaría en cuña.
        relleno = f' fill="{color_figura}" fill-opacity="0.07"' if d.strip().endswith("Z") else ""
        partes.append(f'    <path d="{d}"{relleno}/>')
    partes.append("  </g>")
    partes.append(f'  <g stroke="{color_lineas}" stroke-width="1" stroke-opacity="0.5" stroke-linecap="round">')
    for a, b in signo["constelacion"]["lineas"]:
        (x1, y1), (x2, y2) = estrellas[a], estrellas[b]
        partes.append(f'    <line x1="{x1}" y1="{y1}" x2="{x2}" y2="{y2}"/>')
    partes.append("  </g>")
    partes.append(f'  <g fill="{color_estrellas}"{filtro}>')
    for (x, y), r in zip(estrellas, radios):
        partes.append(f'    <circle cx="{x}" cy="{y}" r="{r:.1f}"/>')
    partes.append("  </g>")
    return partes


def _radios(signo):
    azar = numeros(f"{signo['id']}:radios")
    estrellas = signo["constelacion"]["estrellas"]
    return [2.8] + [(1.6, 2.0, 2.4)[int(next(azar) * 3)] for _ in estrellas[1:]]


def _svg(partes):
    """El archivo SVG completo, con las partes que le tocan a cada variante."""
    return "\n".join(['<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200">', *partes, "</svg>"]) + "\n"


def _cielo(ident):
    """El fondo de cielo nocturno: el degradado, el filtro de brillo de las estrellas y el marco."""
    return [
        "  <defs>",
        f'    <radialGradient id="fondo-{ident}" cx="50%" cy="42%" r="70%">',
        '      <stop offset="0" stop-color="#1c2656"/>',
        '      <stop offset="1" stop-color="#050818"/>',
        "    </radialGradient>",
        f'    <filter id="brillo-{ident}" x="-300%" y="-300%" width="700%" height="700%">',
        '      <feGaussianBlur stdDeviation="1.8" result="halo"/>',
        '      <feMerge><feMergeNode in="halo"/><feMergeNode in="SourceGraphic"/></feMerge>',
        "    </filter>",
        "  </defs>",
        f'  <rect width="200" height="200" rx="14" fill="url(#fondo-{ident})"/>',
        '  <rect x="7" y="7" width="186" height="186" rx="10" fill="none" stroke="#ffffff" stroke-opacity="0.14"/>',
    ]


def _estrellas_de_fondo(ident):
    """45 puntos («M x y h0» con trazo redondo), agrupados por brillo y tamaño en unos pocos trazos.

    Pesan una cuarta parte que un <circle> por estrella.
    """
    azar = numeros(f"{ident}:fondo")
    grupos = {}
    for _ in range(45):
        x, y = entre(azar, 8, 192), entre(azar, 8, 192)
        r, o = entre(azar, 0.4, 1.1), entre(azar, 0.25, 0.8)
        brillo = min((0.3, 0.5, 0.75), key=lambda b: abs(b - o))
        grosor = min((1.0, 1.5, 2.0), key=lambda g: abs(g - 2 * r))
        grupos.setdefault((brillo, grosor), []).append(f"M{x:.1f} {y:.1f}h0")
    return [
        f'  <path stroke="#ffffff" stroke-opacity="{brillo}" stroke-width="{grosor}" '
        f'stroke-linecap="round" d="{"".join(puntos)}"/>'
        for (brillo, grosor), puntos in sorted(grupos.items())
    ]


def svg_de(signo):
    """Ilustración sobre fondo de cielo nocturno. Sin texto: el nombre lo pone quien la muestra."""
    ident = signo["id"]
    return _svg(_cielo(ident) + _estrellas_de_fondo(ident)
                + _figura_y_estrellas(signo, "#e6c98b", "#a9bcff", "#ffffff", _radios(signo), filtro=f' filter="url(#brillo-{ident})"'))


def svg_sin_fondo(signo):
    """La misma figura, transparente y en currentColor: toma el color del texto que la rodea."""
    return _svg(_figura_y_estrellas(signo, "currentColor", "currentColor", "currentColor", _radios(signo)))


__all__ = publicos(globals())
