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
import json
from pathlib import Path

from PIL import Image

from nucleo.escena import CELDA_REVISION
from nucleo.piezas import id_de_pieza
from nucleo.rejilla import guardar_sprites
from nucleo.rutas import RAIZ, SALIDA, del_catalogo, entradas_del_manifest, taxonomia

PAGINA_WEB = SALIDA / "revision" / "web"
CELDA = CELDA_REVISION  # vistas de revisión que guarda el build
COLUMNAS = 20


def _vista(ident):
    """La vista de revisión que guardó el build, a tamaño de celda."""
    img = Image.open(SALIDA / ".cache" / "rev" / f"{ident}.png").convert("RGB")
    return img if img.size == CELDA else img.resize(CELDA, Image.Resampling.LANCZOS)


def main():
    config = taxonomia()
    motivos = del_catalogo("motivos.yaml")
    manifiesto = {e["id"]: e for e in entradas_del_manifest()}
    (PAGINA_WEB / "sprites").mkdir(parents=True, exist_ok=True)

    movimientos, autores, piezas = [], [], []
    for mi, mov in enumerate(config["movimientos"]):
        movimientos.append({"id": mov["id"], "nombre": mov["nombre"]})
        ids = []
        for autor in mov["autores"]:
            autores.append({"m": mov["id"], "id": autor["id"], "nombre": autor["nombre"],
                            "epoca": autor["epoca"], "region": autor["region"]})
            for v, obra in enumerate(autor.get("obras", []), 1):
                ident = id_de_pieza(mov["id"], autor["id"], v)
                e = manifiesto[ident]
                piezas.append({
                    "id": ident, "m": mov["id"], "a": autor["id"], "v": v, "t": obra["titulo"], "tp": obra["tipo"],
                    "de": obra.get("de", ""), "mo": obra["motivo"], "an": obra["animo"], "es": e["arquetipo"],
                    "pa": e["paleta"], "f": e["formato"], "g": obra["gutenberg"]["estado"],
                    "fr": (e.get("frase") or {}).get("texto", ""), "fa": (e.get("frase") or {}).get("autor", ""),
                    "s": [mi, len(ids)],
                })
                ids.append(ident)
        guardar_sprites(PAGINA_WEB / "sprites" / f"{mov['id']}.jpg", [_vista(ident) for ident in ids], CELDA, COLUMNAS)

    datos = {
        "movimientos": movimientos, "autores": autores, "piezas": piezas,
        "motivos": {m["id"]: m["nombre"] for m in motivos["motivos"]},
        "celda": list(CELDA), "columnas": COLUMNAS,
    }
    plantilla = (Path(__file__).with_name("revision_web.html")).read_text(encoding="utf-8")
    html = plantilla.replace("/*__DATOS__*/null", json.dumps(datos, ensure_ascii=False, separators=(",", ":")))
    (PAGINA_WEB / "index.html").write_text(html, encoding="utf-8")
    peso = sum(f.stat().st_size for f in (PAGINA_WEB / "sprites").glob("*.jpg"))
    print(f"página: {(PAGINA_WEB / 'index.html').relative_to(RAIZ)} ({len(piezas)} piezas), "
          f"sprites: {len(movimientos)} ({peso / 1e6:.1f} MB)")


if __name__ == "__main__":
    main()
