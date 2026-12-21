"""Lo que comparten las pruebas de la compilación incremental: un catálogo pequeño en un directorio temporal."""
import yaml

import construir
import copy
import pytest
from apoyo_comun import raiz_temporal
from construccion import ajustes
from construccion.asignacion import ASIGNACIONES
from construccion.frases import cargar_frases
from construccion.informes import RESUMEN


from nucleo.rutas import GENERADOR, taxonomia  # noqa: E402


MOV = "romanticismo"


@pytest.fixture
def catalogo(tmp_path, monkeypatch):
    """Raíz temporal con la taxonomía reducida a un autor de 4 obras."""
    raiz_temporal(monkeypatch, tmp_path)
    (tmp_path / "generator").symlink_to(GENERADOR, target_is_directory=True)
    config = taxonomia()
    mov = next(m for m in config["movimientos"] if m["id"] == MOV)
    autor = copy.deepcopy(mov["autores"][0])
    autor["obras"] = autor["obras"][:4]
    mov["autores"] = [autor]
    config["movimientos"] = [mov]
    ASIGNACIONES.clear()
    cargar_frases.cache_clear()  # apunta al catálogo temporal, no al real

    def guardar(cfg):
        (ajustes.CATALOGO / "taxonomia.yaml").write_text(yaml.safe_dump(cfg, allow_unicode=True, sort_keys=False),
                                                           encoding="utf-8")
    guardar(config)
    yield tmp_path, config, guardar
    cargar_frases.cache_clear()


def construir_movimiento(*extra):
    assert construir.main(["--movimiento", MOV, *extra]) == 0
    return dict(RESUMEN)
