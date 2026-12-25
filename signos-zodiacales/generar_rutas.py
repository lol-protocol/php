"""Rutas del proyecto."""
from pathlib import Path
from generar_exportar import publicos


RAIZ = Path(__file__).resolve().parent


DATOS = RAIZ / "datos" / "signos.json"


CHANGELOG = RAIZ / "CHANGELOG.md"


VECTORES = RAIZ / "datos" / "vectores.json"


SALIDA_SVG = RAIZ / "constelaciones"


SALIDA_SVG_SIN_FONDO = RAIZ / "constelaciones-sin-fondo"


SALIDA_MD = RAIZ / "por-idioma"


SALIDA_REVISION = RAIZ / "revision"


__all__ = publicos(globals())
