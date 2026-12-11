"""Las claves de la caché: cambian con el código y no confunden movimientos de prefijo parecido."""
import pytest
from construccion.asignacion import cargar_animos
from construccion.claves import clave_pieza
from construccion.navegador import chromium
from construccion.seleccion import _huellas_del_movimiento, _movimiento_de

from apoyo_incremental import catalogo  # noqa: F401  (fixture de pytest)


pytestmark = [pytest.mark.lento, pytest.mark.skipif(chromium() is None, reason="hace falta Chromium")]


def test_la_clave_cambia_con_el_codigo_del_generador(catalogo):
    _, config, _ = catalogo
    mov = config["movimientos"][0]
    autor = mov["autores"][0]
    animos = cargar_animos()
    base = clave_pieza("gen-a", config, mov, autor, 1, animos, {})
    assert base == clave_pieza("gen-a", config, mov, autor, 1, animos, {})
    assert base != clave_pieza("gen-b", config, mov, autor, 1, animos, {})


def test_las_previas_de_un_movimiento_no_incluyen_a_los_de_prefijo_parecido():
    ids = ["realismo", "realismo-magico", "gotico"]
    huellas = {"realismo-galdos-01": 1, "realismo-magico-garro-01": 2, "gotico-poe-01": 3}
    assert _huellas_del_movimiento(huellas, "realismo", ids) == {"realismo-galdos-01": 1}
    assert _huellas_del_movimiento(huellas, "realismo-magico", ids) == {"realismo-magico-garro-01": 2}


def test_movimiento_de_no_confunde_prefijos():
    ids = ["realismo", "realismo-magico"]
    assert _movimiento_de("realismo-magico-garro-01", ids) == "realismo-magico"
    assert _movimiento_de("realismo-galdos-01", ids) == "realismo"
    assert _movimiento_de("otro-x-01", ids) is None
