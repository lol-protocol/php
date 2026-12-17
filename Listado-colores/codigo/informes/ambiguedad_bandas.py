"""Las bandas de distancia entre colores y la agrupación de formas por clave."""



# Distancia CIEDE2000 máxima entre los colores de una forma, en bandas. Son los umbrales de cercanía del proyecto
# (3 y 8, ver README), no un estándar.
BANDAS = [("casi iguales", 3.0), ("parecidos", 8.0)]


BANDA_MAYOR = "distintos"


NOMBRES_BANDAS = [nombre for nombre, _ in BANDAS] + [BANDA_MAYOR]


LISTAS = [
    ("dentro", "Dentro de un idioma"),
    ("entre", "Entre idiomas"),
    ("dentro_normalizada", "Dentro de un idioma, solo al normalizar"),
    ("entre_normalizada", "Entre idiomas, solo al normalizar"),
]


def banda(delta):
    for nombre, tope in BANDAS:
        if delta <= tope:
            return nombre
    return BANDA_MAYOR


def _agrupar(filas, clave_de):
    """{clave: {idioma: {'formas': {formas}, 'colores': {hex: {conceptos}}}}} con la clave que dé clave_de(fila)."""
    grupos = {}
    for fila in filas:
        forma, idioma, concepto, color = fila[0], fila[1], fila[4], fila[5]
        por_idioma = grupos.setdefault(clave_de(fila), {}).setdefault(idioma, {"formas": set(), "colores": {}})
        por_idioma["formas"].add(forma)
        por_idioma["colores"].setdefault(color, set()).add(concepto)
    return grupos


def _clave_exacta(fila):
    return fila[0].casefold()


def _clave_normalizada(fila):
    return fila[7]


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
