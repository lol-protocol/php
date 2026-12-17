"""Las hojas de revisión (miniaturas y contacto) se escriben como JPEG."""
from PIL import Image

from qa.hojas import hoja_de_contacto, hoja_de_miniaturas
from nucleo.escena import ALTO, ANCHO


def test_hoja_de_miniaturas_se_guarda(tmp_path):
    piezas = [(f"p{k}", Image.new("RGB", (50, 350), (k * 20, 80, 120))) for k in range(3)]
    salida = tmp_path / "sub" / "mini.jpg"
    hoja_de_miniaturas(piezas, salida, columnas=2)
    with Image.open(salida) as img:
        assert img.format == "JPEG" and img.width > 100


def test_hoja_de_contacto_se_guarda(tmp_path):
    piezas = [(f"Obra {k}", Image.new("RGB", (ANCHO, ALTO), (200, k * 30, 90))) for k in range(4)]
    salida = tmp_path / "otra" / "contacto.jpg"
    hoja_de_contacto(piezas, salida, columnas=2)
    with Image.open(salida) as img:
        assert img.format == "JPEG"
