"""Lo que comparten las pruebas del modelo de datos: los ejemplos, el manifest y un libro de Gutendex de prueba."""
import json
from pathlib import Path


from rutas import RAIZ  # noqa: E402, F401


EJ = RAIZ / "datos" / "ejemplos"


cargar = lambda n: json.loads((EJ / f"{n}.json").read_text(encoding="utf-8"))


from apoyo_comun import MANIFIESTO, PIEZAS  # noqa: E402, F401


def _libro(ident, titulo, autor, nac, mue, descargas=0):
    return {"id": ident, "title": titulo, "languages": ["en"], "download_count": descargas,
            "authors": [{"name": autor, "birth_year": nac, "death_year": mue}]}
