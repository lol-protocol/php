"""Dónde está cada cosa del proyecto: la raíz, el catálogo y los datos. Un solo lugar para todos los módulos."""
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
CATALOGO = RAIZ / "catalog"
DATOS = RAIZ / "datos"
FUENTES = Path(__file__).resolve().parent / "fuentes"


def cargar_yaml(ruta):
    """El YAML de `ruta`, leído como UTF-8."""
    import yaml
    return yaml.safe_load(Path(ruta).read_text(encoding="utf-8"))


def cargar_json(ruta):
    """El JSON de `ruta`, leído como UTF-8."""
    import json
    return json.loads(Path(ruta).read_text(encoding="utf-8"))
