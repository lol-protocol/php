"""La configuración de la API web: qué idiomas se ofrecen, el tamaño máximo y los orígenes CORS."""
import os
from pathlib import Path

from .idiomas import IDIOMAS
from .peticion import MAX_BYTES

CARPETA = Path(__file__).resolve().parent.parent


def _lista(valor):
    return [v.strip() for v in valor.split(",") if v.strip()]


class Configuracion:
    def __init__(self, idiomas=None, max_bytes=MAX_BYTES, origenes=()):
        disponibles = [c for c in IDIOMAS if (CARPETA / "modelo" / IDIOMAS[c].modelo).is_file()]
        if idiomas is None:
            idiomas = disponibles
        desconocidos = [c for c in idiomas if c not in disponibles]
        if desconocidos:
            raise ValueError(f"idiomas sin modelo: {', '.join(desconocidos)} (hay {', '.join(disponibles)})")
        if not idiomas:
            raise ValueError("no hay ningún idioma que ofrecer")
        if max_bytes <= 0:
            raise ValueError("el tamaño máximo tiene que ser mayor que cero")
        self.idiomas = list(idiomas)
        self.max_bytes = max_bytes
        self.origenes = list(origenes)

    @classmethod
    def desde_entorno(cls, entorno=None):
        entorno = os.environ if entorno is None else entorno
        idiomas = _lista(entorno.get("ETIQUETADOR_IDIOMAS", "")) or None
        bruto = entorno.get("ETIQUETADOR_MAX_BYTES", "").strip()
        try:
            max_bytes = int(bruto) if bruto else MAX_BYTES
        except ValueError:
            raise ValueError(f"ETIQUETADOR_MAX_BYTES no es un número: {bruto!r}") from None
        origenes = _lista(entorno.get("ETIQUETADOR_ORIGENES", ""))
        return cls(idiomas, max_bytes, origenes)
