#!/usr/bin/env python3
"""Genera la página de revisión del catálogo (salida/revision/web/).

Una hoja de miniaturas por movimiento (sprites/<movimiento>.jpg, sacadas de la caché
del build) y un index.html con los datos de las 2000 piezas. La página se publica
como Artifact: quien la abre marca cada obra y cada autor como «bien» o «corregir»
con una nota, y esas marcas se guardan en la base de datos del Artifact.

    python generator/bin/construir.py --all          # primero, para tener la caché al día
    python generator/bin/revision_web.py
"""
import _arranque  # noqa: F401

from PIL import Image

from nucleo.escena import CELDA_REVISION
from nucleo.rejilla import guardar_sprites
from nucleo.rutas import RAIZ, SALIDA, del_catalogo, entradas_del_manifest, taxonomia
from pagina_revision import datos, ids_por_movimiento, pagina_con_datos
from pagina_revision.datos import COLUMNAS

PAGINA_WEB = SALIDA / "revision" / "web"


def _vista(ident):
    """La vista de revisión que guardó el build, a tamaño de celda."""
    img = Image.open(SALIDA / ".cache" / "rev" / f"{ident}.png").convert("RGB")
    return img if img.size == CELDA_REVISION else img.resize(CELDA_REVISION, Image.Resampling.LANCZOS)


def main():
    config = taxonomia()
    hojas = PAGINA_WEB / "sprites"
    hojas.mkdir(parents=True, exist_ok=True)
    por_movimiento = ids_por_movimiento(config)
    for mov, ids in por_movimiento.items():
        guardar_sprites(hojas / f"{mov}.jpg", [_vista(ident) for ident in ids], CELDA_REVISION, COLUMNAS)
    contenido = datos(config, del_catalogo("motivos.yaml"), entradas_del_manifest())
    destino = PAGINA_WEB / "index.html"
    destino.write_text(pagina_con_datos(contenido), encoding="utf-8")
    peso = sum(f.stat().st_size for f in hojas.glob("*.jpg"))
    print(f"página: {destino.relative_to(RAIZ)} ({len(contenido['piezas'])} piezas), "
          f"sprites: {len(por_movimiento)} ({peso / 1e6:.1f} MB)")


if __name__ == "__main__":
    main()
