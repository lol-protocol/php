"""El CSV de revisión: una fila por autor y por obra."""
import urllib.parse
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
    for mov in config["movimientos"]:
        for autor in mov["autores"]:
            out.append({"pieza": "", "autor": f"{mov['id']}/{autor['id']}", "obra": autor["nombre"],
                        "buscar": url_de_busqueda(autor["nombre"]), "estado": "", "id": "", "nota": ""})
            for v, obra in enumerate(autor.get("obras", []), 1):
                out.append({"pieza": f"{mov['id']}-{autor['id']}-{v:02d}", "autor": autor["nombre"], "obra": obra["titulo"],
                            "buscar": url_de_busqueda(autor["nombre"], obra.get("de") or obra["titulo"]), "estado": "", "id": "", "nota": ""})
    return out
