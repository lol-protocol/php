"""Cómo se recorre la taxonomía y cómo se llama cada pieza. Un solo lugar para el build, la revisión y Gutenberg."""


def id_de_pieza(movimiento, autor, variante):
    """Id de una pieza a partir de los ids de su movimiento y su autor: «romanticismo-becquer-01»."""
    return f"{movimiento}-{autor}-{variante:02d}"


def recorrer_autores(config, movimiento=None):
    """(movimiento, autor) de toda la taxonomía, o solo los del movimiento con ese id."""
    for mov in config["movimientos"]:
        if not movimiento or mov["id"] == movimiento:
            for autor in mov["autores"]:
                yield mov, autor


def recorrer(config, movimiento=None):
    """(movimiento, autor, variante) de cada obra; la variante empieza en 1."""
    for mov, autor in recorrer_autores(config, movimiento):
        for v in range(1, len(autor.get("obras", [])) + 1):
            yield mov, autor, v
