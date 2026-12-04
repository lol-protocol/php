"""Lo que comparten las pruebas del modelo de datos: los ejemplos, el manifest y un libro de Gutendex de prueba."""
import json
from pathlib import Path


RAIZ = Path(__file__).resolve().parent.parent


EJ = RAIZ / "datos" / "ejemplos"


cargar = lambda n: json.loads((EJ / f"{n}.json").read_text(encoding="utf-8"))


MANIFIESTO = json.loads((RAIZ / "catalog" / "manifest.json").read_text(encoding="utf-8"))


PIEZAS = {e["id"] for e in MANIFIESTO["entradas"]}


def _libro(ident, titulo, autor, nac, mue, descargas=0):
    return {"id": ident, "title": titulo, "languages": ["en"], "download_count": descargas,
            "authors": [{"name": autor, "birth_year": nac, "death_year": mue}]}
