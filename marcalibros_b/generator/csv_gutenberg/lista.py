"""El CSV de revisión: una fila por autor y por obra."""
import csv
import urllib.parse

from nucleo.piezas import id_de_pieza, recorrer_autores
from nucleo.rutas import CATALOGO, REVISION


TAXONOMIA = CATALOGO / "taxonomia.yaml"


CSV_LISTA = REVISION / "REVISION-GUTENBERG.csv"


CAMPOS = ["pieza", "autor", "obra", "buscar", "estado", "id", "nota"]  # `nota`: de dónde sale lo prellenado; `aplicar` la ignora


ESTADOS = {"verificado", "no_disponible"}


def url_de_busqueda(autor, titulo=""):
    q = urllib.parse.urlencode({"query": f"{autor} {titulo}".strip()})
    return f"https://www.gutenberg.org/ebooks/search/?{q}"


def filas(config):
    out = []
    for mov, autor in recorrer_autores(config):
        out.append(_fila("", f"{mov['id']}/{autor['id']}", autor["nombre"], url_de_busqueda(autor["nombre"])))
        for v, obra in enumerate(autor.get("obras", []), 1):
            out.append(_fila(id_de_pieza(mov["id"], autor["id"], v), autor["nombre"], obra["titulo"],
                             url_de_busqueda(autor["nombre"], obra.get("de") or obra["titulo"])))
    return out


def _fila(pieza, autor, obra, buscar):
    return {"pieza": pieza, "autor": autor, "obra": obra, "buscar": buscar, "estado": "", "id": "", "nota": ""}


def escribir_csv(filas_del_csv, ruta):
    ruta.parent.mkdir(parents=True, exist_ok=True)
    with open(ruta, "w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, CAMPOS)
        w.writeheader()
        w.writerows(filas_del_csv)
