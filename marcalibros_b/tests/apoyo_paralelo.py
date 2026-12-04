"""Lo que comparten las pruebas de la generación en paralelo: un catálogo temporal y piezas de caché de ejemplo."""
from pathlib import Path

import pytest
from construccion import ajustes


RAIZ = Path(__file__).resolve().parent.parent


@pytest.fixture
def catalogo(tmp_path, monkeypatch):
    monkeypatch.setattr(ajustes, "CATALOGO", tmp_path)
    return tmp_path


def _pieza(movimiento, n):
    return {"clave": f"k{n}", "huella": "h", "entrada": {"movimiento": movimiento, "id": f"{movimiento}-{n}"}}
