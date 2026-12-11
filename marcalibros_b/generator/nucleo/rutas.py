"""Dónde está cada cosa del proyecto: la raíz, el catálogo y los datos. Un solo lugar para todos los módulos."""
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent.parent
CATALOGO = RAIZ / "catalog"
DATOS = RAIZ / "datos"
FUENTES = Path(__file__).resolve().parent.parent / "fuentes"


def cargar_yaml(ruta):
    """El YAML de `ruta`, leído como UTF-8."""
    import yaml
    return yaml.safe_load(Path(ruta).read_text(encoding="utf-8"))


def cargar_json(ruta):
    """El JSON de `ruta`, leído como UTF-8."""
    import json
    return json.loads(Path(ruta).read_text(encoding="utf-8"))


def del_catalogo(nombre, base=None):
    """Un archivo de catalog/ (YAML o JSON, según su extensión). `base` permite que las pruebas cambien la carpeta."""
    ruta = (base or CATALOGO) / nombre
    return cargar_json(ruta) if ruta.suffix == ".json" else cargar_yaml(ruta)


def taxonomia(base=None):
    """catalog/taxonomia.yaml: movimientos, autores y obras (la fuente de verdad)."""
    return del_catalogo("taxonomia.yaml", base)


def entradas_del_manifest(base=None):
    """Las piezas de catalog/manifest.json."""
    return del_catalogo("manifest.json", base)["entradas"]
