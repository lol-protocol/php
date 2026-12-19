"""El almacén de subidas: ids aleatorios, cuotas, propiedad y concurrencia."""
from modelo import almacen
import editor
import pytest
from editor import subidas

from apoyo_editor import bytes_de_imagen, foto_de_prueba


def test_almacen_ids_aleatorios_cuotas_y_propiedad(tmp_path, monkeypatch):
    a = editor.AlmacenSubidas(tmp_path)
    datos = bytes_de_imagen(foto_de_prueba(), "JPEG")
    i1, i2 = a.guardar("u1", datos), a.guardar("u1", datos)
    assert i1 != i2 and len(i1) == 32 and (tmp_path / f"{i1}.jpg").is_file()
    assert a.ruta(i1, "u1").name == f"{i1}.jpg"
    with pytest.raises(editor.ErrorEditor):
        a.ruta(i1, "u2")  # no es suya
    for mal in ("../x", "a" * 31, "g" * 32, "/etc/passwd", i1.upper()):
        with pytest.raises(editor.ErrorEditor):
            a.ruta(mal, "u1")
    with pytest.raises(editor.ErrorEditor):
        a.ruta(i1, "")  # sin usuario no hay lectura
    monkeypatch.setattr(subidas, "CUOTA_IMAGENES", 2)
    with pytest.raises(editor.ErrorEditor, match="máximo"):
        a.guardar("u1", datos)
    a.guardar("u2", datos)  # la cuota es por usuario
    a.borrar(i1, "u1")
    assert not (tmp_path / f"{i1}.jpg").exists()
    a.guardar("u1", datos)


def test_cuota_de_bytes(tmp_path, monkeypatch):
    a = editor.AlmacenSubidas(tmp_path)
    monkeypatch.setattr(subidas, "CUOTA_BYTES", 10)
    with pytest.raises(editor.ErrorEditor, match="espacio"):
        a.guardar("u1", bytes_de_imagen(foto_de_prueba(), "JPEG"))


def test_subidas_concurrentes_respetan_la_cuota(tmp_path, monkeypatch):
    from concurrent.futures import ThreadPoolExecutor
    a = editor.AlmacenSubidas(tmp_path)
    monkeypatch.setattr(subidas, "CUOTA_IMAGENES", 3)
    datos = bytes_de_imagen(foto_de_prueba(), "JPEG")

    def subir(_):
        try:
            return a.guardar("u1", datos)
        except editor.ErrorEditor:
            return None
    with ThreadPoolExecutor(8) as ex:
        ok = [r for r in ex.map(subir, range(8)) if r]
    assert len(ok) == 3 and a.uso("u1")[0] == 3


def test_la_cuota_aguanta_sin_flock_ni_msvcrt(tmp_path, monkeypatch):
    # sistema sin bloqueo de archivos (o import fallido): sigue habiendo exclusión entre hilos
    from concurrent.futures import ThreadPoolExecutor
    monkeypatch.setattr(almacen, "fcntl", None)
    monkeypatch.setattr(almacen, "msvcrt", None)
    monkeypatch.setattr(subidas, "CUOTA_IMAGENES", 3)
    a = editor.AlmacenSubidas(tmp_path)
    datos = bytes_de_imagen(foto_de_prueba(), "JPEG")

    def subir(_):
        try:
            return a.guardar("u1", datos)
        except editor.ErrorEditor:
            return None
    with ThreadPoolExecutor(8) as ex:
        ok = [r for r in ex.map(subir, range(8)) if r]
    assert len(ok) == 3 and a.uso("u1")[0] == 3
