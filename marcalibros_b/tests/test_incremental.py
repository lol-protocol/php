"""La compilación incremental: qué se reutiliza, qué se rehace y qué se borra."""
import pytest
from construccion.navegador import chromium

from apoyo_incremental import MOV, _ejecutar, catalogo  # noqa: F401  (fixture de pytest)


pytestmark = [pytest.mark.lento, pytest.mark.skipif(chromium() is None, reason="hace falta Chromium")]


def test_segunda_pasada_reutiliza_todo(catalogo):
    raiz, _, _ = catalogo
    assert _ejecutar()["rehechas"] == 4
    archivos = sorted((raiz / "catalog").glob("svg/*")) + sorted((raiz / "catalog").glob("jpg/*"))
    antes = {f: f.stat().st_mtime_ns for f in archivos}
    resumen = _ejecutar()
    assert (resumen["rehechas"], resumen["reutilizadas"], resumen["hojas"]) == (0, 4, 0)
    assert {f: f.stat().st_mtime_ns for f in archivos} == antes, "no debe tocar archivos reutilizados"


def test_cambiar_una_obra_rehace_solo_desde_ella(catalogo):
    _, config, guardar = catalogo
    _ejecutar()
    config["movimientos"][0]["autores"][0]["obras"][2]["motivo"] = "cruz"
    guardar(config)
    resumen = _ejecutar()
    assert f"{MOV}-becquer-03" in resumen["ids_rehechas"]
    assert f"{MOV}-becquer-01" not in resumen["ids_rehechas"]
    assert f"{MOV}-becquer-02" not in resumen["ids_rehechas"]
    assert resumen["rehechas"] < 4 or resumen["reutilizadas"] == 2


def test_quitar_una_obra_borra_su_archivo(catalogo):
    raiz, config, guardar = catalogo
    _ejecutar()
    ultimo = next((raiz / "catalog").glob("svg/*-04.svg"))
    config["movimientos"][0]["autores"][0]["obras"].pop()
    guardar(config)
    _ejecutar()
    assert not ultimo.exists()


def test_archivo_borrado_se_rehace_y_forzar_rehace_todo(catalogo):
    raiz, _, _ = catalogo
    _ejecutar()
    next((raiz / "catalog").glob("svg/*-02.svg")).unlink()
    assert _ejecutar()["ids_rehechas"][0] == f"{MOV}-becquer-02"
    assert _ejecutar("--forzar")["rehechas"] == 4
