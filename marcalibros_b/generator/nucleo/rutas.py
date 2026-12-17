"""Dónde está cada cosa del proyecto. Un solo lugar para todos los módulos.

    datos/estaticos/   lo que escribe una persona y manda sobre todo lo demás (catálogo YAML, fuentes, esquemas…)
    datos/generados/   lo que produce el generador y sí se versiona (manifest, muestras, hashes de referencia)
    salida/            el catálogo completo (SVG, JPG, hojas de revisión, caché): no se versiona, lo publica la CI
"""
from pathlib import Path

GENERADOR = Path(__file__).resolve().parent.parent
RAIZ = GENERADOR.parent

ESTATICOS = RAIZ / "datos" / "estaticos"
CATALOGO = ESTATICOS / "catalogo"  # YAML de entrada: taxonomía, motivos, frases…
ESQUEMAS = ESTATICOS / "esquemas"
EJEMPLOS = ESTATICOS / "ejemplos"
FUENTES = ESTATICOS / "fuentes"
REVISION = ESTATICOS / "revision"

GENERADOS = RAIZ / "datos" / "generados"
SALIDA = RAIZ / "salida"


def cargar_yaml(ruta):
    """El YAML de `ruta`, leído como UTF-8."""
    import yaml
    return yaml.safe_load(Path(ruta).read_text(encoding="utf-8"))


def cargar_json(ruta):
    """El JSON de `ruta`, leído como UTF-8."""
    import json
    return json.loads(Path(ruta).read_text(encoding="utf-8"))


def del_catalogo(nombre, base=None):
    """Un YAML de datos/estaticos/catalogo/. `base` permite que las pruebas cambien la carpeta."""
    return cargar_yaml((base or CATALOGO) / nombre)


def del_manifest(base=None):
    """datos/generados/manifest.json: el índice de todas las piezas. `base` permite que las pruebas cambien la carpeta."""
    return cargar_json((base or GENERADOS) / "manifest.json")


def taxonomia(base=None):
    """taxonomia.yaml: movimientos, autores y obras (la fuente de verdad)."""
    return del_catalogo("taxonomia.yaml", base)


def entradas_del_manifest(base=None):
    """Las piezas del manifest."""
    return del_manifest(base)["entradas"]
