"""Lo que comparten las pruebas de la compilación incremental: un catálogo pequeño en un directorio temporal."""
import shutil
from pathlib import Path

import yaml

import build
import copy
import pytest
from construccion import ajustes
from construccion.asignacion import _ASIGNACIONES
from construccion.frases import cargar_frases
from construccion.informes import RESUMEN


from rutas import RAIZ, CATALOGO  # noqa: E402, F401


MOV = "romanticismo"


@pytest.fixture
def catalogo(tmp_path, monkeypatch):
    """Raíz temporal con la taxonomía reducida a un autor de 4 obras."""
    (tmp_path / "catalog").mkdir()
    (tmp_path / "generator").symlink_to(RAIZ / "generator", target_is_directory=True)
    for nombre in ("motivos.yaml", "animos.yaml", "frases.yaml", "escrituras.yaml", "regiones.yaml"):
        shutil.copy(RAIZ / "catalog" / nombre, tmp_path / "catalog" / nombre)
    config = yaml.safe_load((RAIZ / "catalog" / "taxonomia.yaml").read_text(encoding="utf-8"))
    mov = next(m for m in config["movimientos"] if m["id"] == MOV)
    autor = copy.deepcopy(mov["autores"][0])
    autor["obras"] = autor["obras"][:4]
    mov["autores"] = [autor]
    config["movimientos"] = [mov]
    monkeypatch.setattr(ajustes, "RAIZ", tmp_path)
    monkeypatch.setattr(ajustes, "CATALOGO", tmp_path / "catalog")
    _ASIGNACIONES.clear()
    cargar_frases.cache_clear()  # apunta al catálogo temporal, no al real

    def guardar(cfg):
        (tmp_path / "catalog" / "taxonomia.yaml").write_text(yaml.safe_dump(cfg, allow_unicode=True, sort_keys=False),
                                                           encoding="utf-8")
    guardar(config)
    yield tmp_path, config, guardar
    cargar_frases.cache_clear()


def _ejecutar(*extra):
    assert build.main(["--movimiento", MOV, *extra]) == 0
    return dict(RESUMEN)
