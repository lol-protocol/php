"""Qué familias, caras y trozos de alfabeto lleva cada fuente incrustada, y cómo se miden sus letras."""


from fontTools.ttLib import TTFont

from comun import UNIDADES, contorno_svg

# familia -> prefijo de los archivos de origen, y las caras (estilo, peso) que usan las plantillas
FAMILIAS = {
    "serif": {"prefijo": "source-serif-4", "caras": [("normal", 400), ("italic", 400)]},
    "sans": {"prefijo": "inter", "caras": [("normal", 400), ("normal", 700)]},
}

# Trozos, en orden de prioridad: una letra va solo en el primero que la tiene. «latin» se parte en dos.

TROZOS = [
    ("basico", "latin"),
    ("latin", "latin"),
    ("latin-ext", "latin-ext"),
    ("vietnamita", "vietnamese"),
    ("griego", "greek"),
    ("griego-ext", "greek-ext"),
    ("cirilico", "cyrillic"),
    ("cirilico-ext", "cyrillic-ext"),
]

BASICO = range(0x20, 0x7F)


def rangos(codigos: list[int]) -> str:
    """Códigos como un `unicode-range` de CSS: U+20-7E,U+A0."""
    partes = []
    ordenados = sorted(codigos)
    inicio = anterior = ordenados[0]
    for codigo in ordenados[1:] + [None]:
        if codigo is not None and codigo == anterior + 1:
            anterior = codigo
            continue
        partes.append(f"U+{inicio:X}" if inicio == anterior else f"U+{inicio:X}-{anterior:X}")
        if codigo is not None:
            inicio = anterior = codigo
    return ",".join(partes)


def contornos(fuente: TTFont, codigos: list[int], cmap: dict[int, str], por_em: int) -> dict[str, list]:
    """Por código Unicode: [avance, contorno SVG], en milésimas de em, con la y hacia abajo y la línea base en 0.

    Los números van redondeados a enteros: a 20 mm de tamaño de letra, una milésima son 0,02 mm.
    """
    glifos = fuente.getGlyphSet()
    hmtx = fuente["hmtx"]
    escala = UNIDADES / por_em
    resultado: dict[str, list] = {}
    for codigo in codigos:
        if codigo not in cmap:
            continue
        nombre = cmap[codigo]
        resultado[str(codigo)] = [round(hmtx[nombre][0] * escala), contorno_svg(glifos, nombre, escala)]
    return resultado


def letras_del_trozo(fuente: TTFont, trozo: str, usados: set[int]) -> set[int]:
    """Las letras de la fuente que van en `trozo`: las que no están en un trozo anterior (`usados`)."""
    disponibles = {c for c in fuente.getBestCmap() if c >= 0x20 and c not in usados}
    if trozo == "basico":
        disponibles &= set(BASICO)
    elif trozo == "latin":
        disponibles -= set(BASICO)
    return disponibles
