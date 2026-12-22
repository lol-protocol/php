"""Lo que se escribe en disco al preparar las fuentes: carpetas, WOFF2 recortados, contornos y tablas."""

import gzip
import json

from fontTools.subset import Options, Subsetter
from fontTools.ttLib import TTFont

from comun import FUENTES_CONTORNOS, FUENTES_WOFF2, TABLAS


def recortar(fuente: TTFont, codigos: set[int]) -> None:
    """Deja en la fuente solo las letras `codigos` (sin hinting ni contorno de .notdef) y la prepara para WOFF2."""
    opciones = Options()
    opciones.flavor = "woff2"
    opciones.hinting = False
    opciones.desubroutinize = True
    opciones.notdef_outline = False
    opciones.name_IDs = [1, 2]
    opciones.layout_features = ["kern", "liga", "ccmp", "locl", "mark", "mkmk"]
    subsetter = Subsetter(opciones)
    subsetter.populate(unicodes=sorted(codigos))
    subsetter.subset(fuente)


def guardar(fuente: TTFont, codigos: set[int], nombre: str, cmap: dict[int, str], por_em: int) -> None:
    """Escribe el WOFF2 de un trozo y el archivo con los contornos de sus letras."""
    # mtime=0: el mismo contenido da siempre los mismos bytes
    with gzip.GzipFile(FUENTES_CONTORNOS / nombre.replace(".woff2", ".json.gz"), "wb", compresslevel=9, mtime=0) as destino:
        destino.write(json.dumps(contornos(fuente, sorted(codigos), cmap, por_em), separators=(",", ":")).encode("utf-8"))
    fuente.flavor = "woff2"
    fuente.save(FUENTES_WOFF2 / nombre)


def escribir_tablas(indice: dict, anchos: dict) -> None:
    """Guarda el índice de trozos de cada cara y la tabla de anchos de sus letras en `datos/tablas/`."""
    (TABLAS / "indice-de-fuentes.json").write_text(json.dumps({"caras": indice}, separators=(",", ":")) + "\n", encoding="utf-8")
    (TABLAS / "anchos.json").write_text(json.dumps(anchos, separators=(",", ":")) + "\n", encoding="utf-8")


def preparar_carpetas() -> None:
    """Crea las carpetas de salida y borra los WOFF2 y contornos de la vez anterior."""
    for carpeta in (FUENTES_WOFF2, FUENTES_CONTORNOS, TABLAS):
        carpeta.mkdir(parents=True, exist_ok=True)
    for viejo in [*FUENTES_WOFF2.glob("*.woff2"), *FUENTES_CONTORNOS.glob("*.json.gz")]:
        viejo.unlink()
