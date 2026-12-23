"""Lo que comparten las pruebas del modelo de datos: los ejemplos, el manifest y un libro de Gutendex de prueba."""
from nucleo.rutas import EJEMPLOS, cargar_json

from apoyo_comun import MANIFIESTO, PIEZAS  # noqa: F401  (las pruebas los toman de aquí)


def cargar(nombre):
    """Un ejemplo de datos/estaticos/ejemplos/."""
    return cargar_json(EJEMPLOS / f"{nombre}.json")


def libro_de_prueba(ident, titulo, autor, nac, mue, descargas=0):
    return {"id": ident, "title": titulo, "languages": ["en"], "download_count": descargas,
            "authors": [{"name": autor, "birth_year": nac, "death_year": mue}]}
