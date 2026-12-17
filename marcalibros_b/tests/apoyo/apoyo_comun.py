"""Lo que comparten todos los módulos de apoyo de las pruebas: el manifest del catálogo, los ids de sus piezas y
la raíz temporal con la que se prueba el build sin tocar los datos reales."""
import shutil

from construccion import ajustes
from nucleo.rutas import CATALOGO, FUENTES, del_manifest

MANIFIESTO = del_manifest()
PIEZAS = {e["id"] for e in MANIFIESTO["entradas"]}

YAML_DEL_RENDER = ("animos.yaml", "motivos.yaml", "frases.yaml", "escrituras.yaml", "regiones.yaml")


def raiz_temporal(monkeypatch, tmp_path):
    """Una raíz de proyecto mínima en `tmp_path` (los YAML que parametrizan el render, las fuentes enlazadas y las
    carpetas de datos generados y de salida) y `construccion.ajustes` apuntando a ella. El generador va aparte."""
    estaticos = tmp_path / "datos" / "estaticos"
    (estaticos / "catalogo").mkdir(parents=True)
    for nombre in YAML_DEL_RENDER:
        shutil.copy(CATALOGO / nombre, estaticos / "catalogo" / nombre)
    (estaticos / "fuentes").symlink_to(FUENTES, target_is_directory=True)
    rutas = {"RAIZ": tmp_path, "CATALOGO": estaticos / "catalogo", "FUENTES": estaticos / "fuentes",
             "GENERADOS": tmp_path / "datos" / "generados", "SALIDA": tmp_path / "salida"}
    for nombre, ruta in rutas.items():
        monkeypatch.setattr(ajustes, nombre, ruta)
    return tmp_path
