"""Lo que comparten las pruebas del editor: el manifest, fotos de ejemplo y recetas."""
import io

from PIL import Image


from nucleo.rutas import RAIZ  # noqa: E402, F401


from apoyo_comun import MANIFIESTO, PIEZAS  # noqa: E402, F401


def bytes_de_imagen(im, formato, **kw):
    b = io.BytesIO()
    im.save(b, formato, **kw)
    return b.getvalue()


def foto_de_prueba(color=(120, 140, 160), tam=(600, 1500)):
    return Image.new("RGB", tam, color)


def receta_de_prueba(fondo, texto=None):
    r = {"fondo": fondo}
    if texto:
        r["texto"] = texto
    return {"id": "usr:" + "ab" * 16, "origen": "usuario", "version": 1, "propietario": "u1",
            "creado": "2026-10-18T09:30:00Z", "receta": r}
