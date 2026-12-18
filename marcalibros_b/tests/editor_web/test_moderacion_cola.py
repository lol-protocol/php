"""La cola de revisión humana, el esquema de compartir y el borrado de imágenes en cascada."""
import copy
import editor
import modelo
import moderacion as mod
import pytest

from apoyo_moderacion import PIEZAS, diseno_de_prueba, jpeg_de_prueba, almacen  # noqa: F401  (fixture de pytest)


def test_cola_de_revision_humana(almacen):
    img = {"tipo": "imagen", "imagen": "a" * 32, "recorte": {"x": 0, "y": 0, "ancho": 100, "alto": 700}}
    almacen.guardar(diseno_de_prueba("33" * 16, fondo=img, creado="2026-10-18T10:00:00Z"))
    almacen.guardar(diseno_de_prueba("44" * 16, fondo=img, creado="2026-10-18T09:00:00Z"))
    for n in ("33", "44"):
        doc, v = mod.pedir_publicacion(almacen, f"usr:{n * 16}", "u1")
        assert doc["moderacion"] == "pendiente" and doc["visibilidad"] == "privado" and v["veredicto"] == "revision"
    assert [d["id"][4:6] for d in mod.cola(almacen)] == ["44", "33"]  # el más antiguo primero
    aprobado = mod.aprobar(almacen, "usr:" + "44" * 16)
    assert aprobado["visibilidad"] == "compartido" and aprobado["moderacion"] == "aprobado" and "revisado" in aprobado
    with pytest.raises(mod.ErrorModeracion, match="motivo"):
        mod.rechazar(almacen, "usr:" + "33" * 16, "  ")
    r = mod.rechazar(almacen, "usr:" + "33" * 16, "Foto de una persona identificable")
    assert r["moderacion"] == "rechazado" and r["visibilidad"] == "privado" and modelo.validar_diseno(r, PIEZAS) == []
    assert mod.cola(almacen) == []
    with pytest.raises(mod.ErrorModeracion, match="pendiente"):
        mod.aprobar(almacen, "usr:" + "44" * 16)  # ya resuelto


def test_el_esquema_no_deja_compartir_sin_aprobar_ni_rechazar_sin_motivo():
    d = diseno_de_prueba()
    assert modelo.validar_diseno({**d, "visibilidad": "compartido"}, PIEZAS)
    assert modelo.validar_diseno({**d, "visibilidad": "compartido", "moderacion": "pendiente"}, PIEZAS)
    assert modelo.validar_diseno({**d, "moderacion": "rechazado"}, PIEZAS)  # sin motivo
    assert modelo.validar_diseno({**d, "moderacion": "rechazado", "moderacion_motivo": "x", "visibilidad": "compartido"}, PIEZAS)
    assert modelo.validar_diseno({**d, "moderacion": "rechazado", "moderacion_motivo": "x"}, PIEZAS) == []
    catalogo = {"id": "cat:romanticismo-becquer-01", "origen": "catalogo", "version": 1, "pieza": "romanticismo-becquer-01"}
    assert modelo.validar_diseno({**catalogo, "moderacion_motivo": "x"}, PIEZAS)


def test_borrar_una_imagen_avisa_de_los_disenos_que_la_usan(tmp_path, almacen):
    subidas = editor.AlmacenSubidas(tmp_path / "subidas")
    img = subidas.guardar("u1", jpeg_de_prueba())
    fondo = {"tipo": "imagen", "imagen": img, "recorte": {"x": 0, "y": 0, "ancho": 100, "alto": 700}}
    almacen.guardar(diseno_de_prueba("55" * 16, fondo=fondo))
    almacen.guardar(diseno_de_prueba("66" * 16, fondo=copy.deepcopy(fondo), usuario="u1"))
    almacen.guardar(diseno_de_prueba("77" * 16))  # no la usa
    assert {d["id"][4:6] for d in mod.usos_de_imagen(almacen, img)} == {"55", "66"}
    with pytest.raises(mod.ErrorModeracion, match="2 diseño"):
        mod.borrar_imagen(subidas, almacen, img, "u1")
    assert subidas.ruta(img, "u1").exists() and len(almacen.todos()) == 3  # no se tocó nada
    with pytest.raises(editor.ErrorEditor):
        mod.borrar_imagen(subidas, almacen, img, "otro", forzar=True)  # no es suya
    borrados = mod.borrar_imagen(subidas, almacen, img, "u1", forzar=True)
    assert sorted(b[4:6] for b in borrados) == ["55", "66"]
    assert [d["id"][4:6] for d in almacen.todos()] == ["77"]
    with pytest.raises(editor.ErrorEditor):
        subidas.ruta(img, "u1")


def test_una_imagen_sin_usos_se_borra_sin_forzar(tmp_path, almacen):
    subidas = editor.AlmacenSubidas(tmp_path / "subidas")
    img = subidas.guardar("u1", jpeg_de_prueba())
    assert mod.borrar_imagen(subidas, almacen, img, "u1") == []


def test_una_marca_resuelve_su_diseno_o_ninguno(almacen):
    almacen.guardar(diseno_de_prueba("88" * 16))
    assert mod.resolver_diseno("usr:" + "88" * 16, almacen, PIEZAS)["propietario"] == "u1"
    assert mod.resolver_diseno("cat:romanticismo-becquer-01", almacen, PIEZAS)["pieza"] == "romanticismo-becquer-01"
    assert mod.resolver_diseno("usr:" + "99" * 16, almacen, PIEZAS) is None  # se borró
    assert mod.resolver_diseno("cat:no-existe-01", almacen, PIEZAS) is None
