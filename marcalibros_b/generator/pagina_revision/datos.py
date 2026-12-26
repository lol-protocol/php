"""Lo que la página de revisión sabe de cada movimiento, autor y pieza, en forma compacta."""
from nucleo.escena import CELDA_REVISION
from nucleo.piezas import id_de_pieza, recorrer

COLUMNAS = 20  # piezas por fila en cada hoja de miniaturas


def ids_por_movimiento(config):
    """{id del movimiento: [ids de sus piezas]}, en el orden de su hoja de miniaturas."""
    ids = {mov["id"]: [] for mov in config["movimientos"]}
    for mov, autor, v in recorrer(config):
        ids[mov["id"]].append(id_de_pieza(mov["id"], autor["id"], v))
    return ids


def _pieza(mov, autor, v, entrada, lugar):
    obra, frase = autor["obras"][v - 1], entrada.get("frase") or {}
    return {
        "id": entrada["id"], "m": mov["id"], "a": autor["id"], "v": v, "t": obra["titulo"], "tp": obra["tipo"],
        "de": obra.get("de", ""), "mo": obra["motivo"], "an": obra["animo"], "es": entrada["arquetipo"],
        "pa": entrada["paleta"], "f": entrada["formato"], "g": obra["gutenberg"]["estado"],
        "fr": frase.get("texto", ""), "fa": frase.get("autor", ""), "s": lugar,
    }


def datos(config, motivos, entradas):
    """El objeto que recibe la página. `s` de cada pieza es [índice de su movimiento, su lugar en la hoja]."""
    manifiesto = {e["id"]: e for e in entradas}
    lugar = {ident: [mi, k] for mi, ids in enumerate(ids_por_movimiento(config).values()) for k, ident in enumerate(ids)}
    piezas = []
    for mov, autor, v in recorrer(config):
        ident = id_de_pieza(mov["id"], autor["id"], v)
        piezas.append(_pieza(mov, autor, v, manifiesto[ident], lugar[ident]))
    return {
        "movimientos": [{"id": m["id"], "nombre": m["nombre"]} for m in config["movimientos"]],
        "autores": [{"m": m["id"], **{k: a[k] for k in ("id", "nombre", "epoca", "region")}}
                    for m in config["movimientos"] for a in m["autores"]],
        "piezas": piezas,
        "motivos": {m["id"]: m["nombre"] for m in motivos["motivos"]},
        "celda": list(CELDA_REVISION), "columnas": COLUMNAS,
    }
