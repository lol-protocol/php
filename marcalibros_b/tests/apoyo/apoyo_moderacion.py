"""Lo que comparten las pruebas de moderación: diseños de ejemplo, imágenes y el almacén de prueba."""
import moderacion as mod
import pytest


from apoyo_comun import PIEZAS  # noqa: E402, F401
from apoyo_editor import bytes_de_imagen, foto_de_prueba, receta_de_prueba


def diseno_de_prueba(ident="ab" * 16, frase="Lee despacio.", autor="Yo", fondo=None, usuario="u1", creado="2026-10-18T09:30:00Z"):
    fondo = fondo or {"tipo": "generado", "paleta": "noche", "arquetipo": "colinas"}
    return {**receta_de_prueba(fondo, {"frase": frase, "autor": autor}), "id": "usr:" + ident, "propietario": usuario, "creado": creado}


@pytest.fixture
def almacen(tmp_path):
    return mod.AlmacenDisenos(tmp_path / "disenos.json", PIEZAS)


def jpeg_de_prueba():
    return bytes_de_imagen(foto_de_prueba((90, 120, 150), (300, 800)), "JPEG")
