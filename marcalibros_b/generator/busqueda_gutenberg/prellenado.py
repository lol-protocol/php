"""El CSV prellenado con los ids que Gutendex da sin ambigüedad."""
import csv

from csv_gutenberg.lista import CAMPOS, filas as filas_de_lista
from modelo import anios_de_vida, autor_del_libro, obra_base, obras_del_libro

from .consulta import consultar


MUERTE_CON_DERECHOS = 1955  # como en qa.MUERTE_MAXIMA: un autor muerto después no está en Gutenberg salvo excepciones


def elegir_candidato(candidatos):
    """El libro de una obra entre varios candidatos (Gutendex repite ediciones): el más descargado si todos
    comparten título; None si hay títulos distintos (ambiguo)."""
    titulos = {c["title"].strip().lower() for c in candidatos}
    if len(titulos) != 1:
        return None
    return max(candidatos, key=lambda c: (c.get("download_count", 0), -c["id"]))


def prellenar(config, buscar=consultar, movimiento=None):
    """Filas para `gutenberg_manual.py aplicar` con lo que Gutendex permite afirmar:
    - obra: `verificado` con el id del libro si su autor y su título coinciden con una sola edición (o varias con el
      mismo título: se toma la más descargada); sin candidatos o con títulos distintos, se deja en blanco;
    - tema «de» otra obra: el id de esa obra, solo si ella quedó verificada;
    - autor sin ningún libro y muerto después de 1955: `no_disponible`. Gutendex no da ids de autor: los demás quedan en blanco."""
    filas = {f["pieza"] or f["autor"]: f for f in filas_de_lista(config)}
    for mov in config["movimientos"]:
        if movimiento and mov["id"] != movimiento:
            continue
        for autor in mov["autores"]:
            libros = [b for b in buscar(autor["nombre"]) if autor_del_libro(b, autor)]
            por_obra = {}
            for libro in libros:
                for v, coincide in enumerate(obras_del_libro(libro, autor), 1):
                    if coincide and not autor["obras"][v - 1].get("de"):
                        por_obra.setdefault(v, []).append(libro)
            ids_base = {}
            for v, obra in enumerate(autor["obras"], 1):
                fila = filas[f"{mov['id']}-{autor['id']}-{v:02d}"]
                if v in por_obra:
                    elegido = elegir_candidato(por_obra[v])
                    if elegido:
                        fila.update(estado="verificado", id=str(elegido["id"]),
                                    nota=f"Gutendex: «{elegido['title']}», {len(por_obra[v])} edición(es)")
                        ids_base[v - 1] = fila
                    else:
                        fila["nota"] = "ambiguo: " + "; ".join(sorted({f"{c['id']} «{c['title']}»" for c in por_obra[v]}))
            for v, obra in enumerate(autor["obras"], 1):  # los temas «de» una obra heredan su id
                base_i = obra_base(autor, obra["de"]) if obra.get("de") else None
                if base_i in ids_base:
                    base = ids_base[base_i]
                    filas[f"{mov['id']}-{autor['id']}-{v:02d}"].update(
                        estado="verificado", id=base["id"], nota=f"tema de «{obra['de']}» (id de la obra)")
            anios = anios_de_vida(autor.get("epoca"))
            if not libros and anios and anios[1] > MUERTE_CON_DERECHOS:
                filas[f"{mov['id']}/{autor['id']}"].update(estado="no_disponible", nota=f"sin libros en Gutendex; murió en {anios[1]}")
    return list(filas.values())


def escribir_csv(filas, ruta):
    ruta.parent.mkdir(parents=True, exist_ok=True)
    with open(ruta, "w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, CAMPOS)
        w.writeheader()
        w.writerows(filas)
