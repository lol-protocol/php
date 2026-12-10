"""Lo que comparten las pruebas de moderación: diseños de ejemplo, imágenes y el almacén de prueba."""
import io
import json
from pathlib import Path

from PIL import Image

import moderacion as mod
import pytest


from rutas import RAIZ  # noqa: E402, F401


from apoyo_comun import MANIFIESTO, PIEZAS  # noqa: E402, F401


def _diseno(ident="ab" * 16, frase="Lee despacio.", autor="Yo", fondo=None, usuario="u1", creado="2026-10-18T09:30:00Z"):
    receta = {"fondo": fondo or {"tipo": "generado", "paleta": "noche", "arquetipo": "colinas"},
              "texto": {"frase": frase, "autor": autor}}
    return {"id": "usr:" + ident, "origen": "usuario", "version": 1, "propietario": usuario, "creado": creado, "receta": receta}


@pytest.fixture
def almacen(tmp_path):
    return mod.AlmacenDisenos(tmp_path / "disenos.json", PIEZAS)


def _jpeg():
    b = io.BytesIO()
    Image.new("RGB", (300, 800), (90, 120, 150)).save(b, "JPEG")
    return b.getvalue()
