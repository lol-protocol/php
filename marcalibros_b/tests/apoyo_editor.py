"""Lo que comparten las pruebas del editor: el manifest, fotos de ejemplo y recetas."""
import io
import json
from pathlib import Path

from PIL import Image


RAIZ = Path(__file__).resolve().parent.parent


MANIFIESTO = json.loads((RAIZ / "catalog" / "manifest.json").read_text(encoding="utf-8"))


PIEZAS = {e["id"] for e in MANIFIESTO["entradas"]}


def _bytes(im, formato, **kw):
    b = io.BytesIO()
    im.save(b, formato, **kw)
    return b.getvalue()


def _foto(color=(120, 140, 160), tam=(600, 1500)):
    return Image.new("RGB", tam, color)


def _receta(fondo, texto=None):
    r = {"fondo": fondo}
    if texto:
        r["texto"] = texto
    return {"id": "usr:" + "ab" * 16, "origen": "usuario", "version": 1, "propietario": "u1",
            "creado": "2026-10-18T09:30:00Z", "receta": r}
