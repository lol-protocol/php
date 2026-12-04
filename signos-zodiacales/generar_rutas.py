"""Rutas del proyecto."""
from pathlib import Path


RAIZ = Path(__file__).resolve().parent


DATOS = RAIZ / "datos" / "signos.json"


CHANGELOG = RAIZ / "CHANGELOG.md"


VECTORES = RAIZ / "datos" / "vectores.json"


SALIDA_SVG = RAIZ / "constelaciones"


SALIDA_SVG_SIN_FONDO = RAIZ / "constelaciones-sin-fondo"


SALIDA_MD = RAIZ / "por-idioma"


SALIDA_REVISION = RAIZ / "revision"


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
