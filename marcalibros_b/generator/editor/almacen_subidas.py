"""El almacén de las imágenes que sube cada persona, con sus cuotas."""
import os
from pathlib import Path

from PIL import Image

import secrets
from modelo.almacen import Documentos

from . import subidas
from .subidas import ErrorEditor, recodificar


class AlmacenSubidas:
    """Directorio de imágenes ya recodificadas, con nombre aleatorio y cuotas por usuario.
    El índice (`indice.json`) asocia cada id a su propietario y tamaño."""

    def __init__(self, directorio):
        self.dir = Path(directorio)
        self.dir.mkdir(parents=True, exist_ok=True)
        self._indice = Documentos(self.dir / "indice.json")

    def uso(self, usuario):
        mias = [v for v in self._indice.leer().values() if v["usuario"] == usuario]
        return len(mias), sum(v["bytes"] for v in mias)

    def guardar(self, usuario, datos):
        """Devuelve el id (32 hex) de la imagen guardada."""
        jpeg = recodificar(datos)
        with self._indice.editar() as indice:
            mias = [v for v in indice.values() if v["usuario"] == usuario]
            if len(mias) >= subidas.CUOTA_IMAGENES:
                raise ErrorEditor(f"has llegado al máximo de {subidas.CUOTA_IMAGENES} imágenes")
            if sum(v["bytes"] for v in mias) + len(jpeg) > subidas.CUOTA_BYTES:
                raise ErrorEditor("has agotado tu espacio de imágenes")
            ident = secrets.token_hex(16)
            ruta = self.dir / f"{ident}.jpg"
            tmp = ruta.with_suffix(".tmp")
            tmp.write_bytes(jpeg)
            os.replace(tmp, ruta)
            indice[ident] = {"usuario": usuario, "bytes": len(jpeg)}
        return ident

    def ruta(self, ident, usuario):
        """Ruta de una imagen del usuario. El id debe ser hexadecimal (nunca se compone una ruta con
        entrada libre) y `usuario` es obligatorio: no existe lectura sin comprobar propietario."""
        if not usuario or len(ident) != 32 or any(c not in "0123456789abcdef" for c in ident):
            raise ErrorEditor("imagen desconocida")
        info = self._indice.leer().get(ident)
        if not info or info["usuario"] != usuario:
            raise ErrorEditor("imagen desconocida")
        return self.dir / f"{ident}.jpg"

    def dimensiones(self, ident, usuario):
        """(ancho, alto) de la imagen GUARDADA (ya orientada y reducida): los recortes se miden sobre ella."""
        with Image.open(self.ruta(ident, usuario)) as im:
            return im.size

    def borrar(self, ident, usuario):
        ruta = self.ruta(ident, usuario)
        with self._indice.editar() as indice:
            ruta.unlink(missing_ok=True)
            indice.pop(ident, None)
