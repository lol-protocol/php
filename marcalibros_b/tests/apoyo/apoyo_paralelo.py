"""Lo que comparten las pruebas de la generación en paralelo: un catálogo temporal y piezas de caché de ejemplo."""

import pytest
from construccion import ajustes


@pytest.fixture
def catalogo(tmp_path, monkeypatch):
    monkeypatch.setattr(ajustes, "SALIDA", tmp_path)
    return tmp_path


def pieza_de_prueba(movimiento, n):
    return {"clave": f"k{n}", "huella": "h", "entrada": {"movimiento": movimiento, "id": f"{movimiento}-{n}"}}
