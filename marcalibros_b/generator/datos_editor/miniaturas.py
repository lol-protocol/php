"""Los sprites de las plantillas (miniaturas y escenas en vectores) que carga el editor."""
import json

from PIL import Image

import editor
from nucleo.render_raster import a_imagen
from nucleo.rutas import RAIZ
from nucleo.escena import CELDA_REVISION, ESCALA_REVISION

from .contenido import COLUMNAS, manifiesto_del_editor


SPRITES = RAIZ / "editor" / "plantillas"


def escena_compacta(esc):
    """Primitivas de una escena en forma compacta para la página (sin texto; coordenadas a 0,1 px):
    ["g", arriba, abajo, [[pos, color]…]], ["c", cx, cy, r, color], ["p", color, [x0, y0, x1, y1…]],
    ["v", x0, y0, x1, y1, color, opacidad]."""
    def r(v):
        return round(v, 1)

    salida = []
    for pr in esc.primitivas:
        t = pr["tipo"]
        if t == "degradado":
            salida.append(["g", pr["arriba"], pr["abajo"], [[q, c] for q, c in pr.get("paradas", ())]])
        elif t == "circulo":
            salida.append(["c", r(pr["cx"]), r(pr["cy"]), r(pr["r"]), pr["color"]])
        elif t == "poligono":
            salida.append(["p", pr["color"], [r(v) for punto in pr["puntos"] for v in punto]])
        elif t == "velo":
            salida.append(["v", r(pr["x0"]), r(pr["y0"]), r(pr["x1"]), r(pr["y1"]), pr["color"], pr["opacidad"]])
    return salida


def sprites(movimientos=None):
    """Escribe un sprite por movimiento con el fondo de cada plantilla, tal como lo dibuja la receta (sin texto)."""
    SPRITES.mkdir(parents=True, exist_ok=True)
    manifiesto = {"entradas": manifiesto_del_editor()}
    por_mov = {}
    for e in manifiesto["entradas"]:
        por_mov.setdefault(e["movimiento"], []).append(e["id"])
    hechos = []
    for mov, ids in por_mov.items():
        if movimientos and mov not in movimientos:
            continue
        ancho, alto = CELDA_REVISION
        escenas = []
        hoja = Image.new("RGB", (COLUMNAS * ancho, ((len(ids) + COLUMNAS - 1) // COLUMNAS) * alto), (0, 0, 0))
        for k, ident in enumerate(ids):
            esc = editor.fondo_de_pieza(ident, manifiesto)
            escenas.append(escena_compacta(esc))
            img = a_imagen(esc, ESCALA_REVISION)
            hoja.paste(img, ((k % COLUMNAS) * ancho, (k // COLUMNAS) * alto))
        hoja.save(SPRITES / f"{mov}.jpg", "JPEG", quality=78, optimize=True, progressive=True)
        (SPRITES / f"{mov}.json").write_text(json.dumps(escenas, separators=(",", ":")), encoding="utf-8")
        hechos.append(mov)
    return hechos
