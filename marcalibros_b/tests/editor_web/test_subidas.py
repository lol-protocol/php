"""Subidas: qué imágenes se aceptan y cómo se recodifican."""
import io

from PIL import Image

import editor
import pytest
from editor import subidas

from apoyo_editor import bytes_de_imagen, foto_de_prueba


def test_acepta_jpg_png_webp_y_recodifica_a_jpeg_sin_metadatos():
    exif = Image.Exif()
    exif[0x010E] = "descripción privada"  # ImageDescription
    exif[0x0112] = 6  # rotada
    jpg = bytes_de_imagen(foto_de_prueba(), "JPEG", exif=exif)
    png = bytes_de_imagen(Image.new("RGBA", (300, 800), (10, 200, 30, 128)), "PNG")
    webp = bytes_de_imagen(foto_de_prueba(tam=(400, 900)), "WEBP")
    for datos in (jpg, png, webp):
        salida = Image.open(io.BytesIO(editor.recodificar(datos)))
        assert salida.format == "JPEG" and salida.mode == "RGB"
        assert not salida.info.get("exif") and not salida.getexif()
    assert Image.open(io.BytesIO(editor.recodificar(jpg))).size == (1500, 600)  # orientación aplicada


@pytest.mark.parametrize("datos", [
    b'<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
    b"GIF89a\x01\x00\x01\x00\x00\x00\x00;",
    b"%PDF-1.4 ...",
    b"MZ\x90\x00 ejecutable",
    b"",
    b"\xff\xd8\xff truncado",
])
def test_rechaza_lo_que_no_es_imagen_permitida(datos):
    with pytest.raises(editor.ErrorEditor):
        editor.recodificar(datos)


def test_limites_de_bytes_pixeles_y_tamano_minimo(monkeypatch):
    with pytest.raises(editor.ErrorEditor, match="grande"):
        editor.recodificar(bytes_de_imagen(Image.new("L", (6000, 5000)), "PNG"))  # 30 MP, pesa poco
    with pytest.raises(editor.ErrorEditor, match="pequeña"):
        editor.recodificar(bytes_de_imagen(foto_de_prueba(tam=(40, 300)), "PNG"))
    monkeypatch.setattr(subidas, "MAX_BYTES", 1000)
    with pytest.raises(editor.ErrorEditor, match="pesa"):
        editor.recodificar(bytes_de_imagen(foto_de_prueba(), "JPEG"))


def test_png_con_extension_o_contenido_enganoso_no_pasa():
    # firma de PNG pero cuerpo de otra cosa
    with pytest.raises(editor.ErrorEditor):
        editor.recodificar(b"\x89PNG\r\n\x1a\n" + b"<svg/>" * 50)


def test_foto_de_movil_mpo_y_png_de_16_bits():
    # MPO: JPEG con imágenes extra (fotos de móvil); se acepta y se usa la primera
    mpo = bytes_de_imagen(foto_de_prueba(), "MPO", save_all=True, append_images=[foto_de_prueba((10, 10, 10))])
    assert editor.recodificar(mpo)[:3] == b"\xff\xd8\xff"
    # 16 bits en grises: no debe saturar a blanco/negro
    gris16 = Image.new("I;16", (200, 800), 30000)
    salida = Image.open(io.BytesIO(editor.recodificar(bytes_de_imagen(gris16, "PNG"))))
    assert 100 < salida.convert("L").getpixel((10, 10)) < 140


def test_transparencia_de_16_bits_y_alargadas():
    negro_transparente = bytes_de_imagen(Image.new("RGB", (100, 700)), "PNG", transparency=(0, 0, 0))
    assert Image.open(io.BytesIO(editor.recodificar(negro_transparente))).getpixel((5, 5)) == (255, 255, 255)
    casi_negra = bytes_de_imagen(Image.new("I;16", (100, 700), 200), "PNG")  # 200 de 65535
    assert Image.open(io.BytesIO(editor.recodificar(casi_negra))).getpixel((5, 5)) == (0, 0, 0)
    with pytest.raises(editor.ErrorEditor, match="alargada"):
        editor.recodificar(bytes_de_imagen(Image.new("RGB", (60, 8000)), "PNG"))
