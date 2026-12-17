"""El manifiesto como TSV: se arma desde los archivos y se compara con el guardado."""
from nucleo.rutas import RAIZ

from .filas import COLUMNAS, archivos, fila

MANIFIESTO = RAIZ / "manifiesto.tsv"


def _limpio(valor):
    return str(valor).replace("\t", " ").replace("\n", " ")


def texto_del_manifiesto():
    lineas = ["\t".join(COLUMNAS)]
    for ruta in sorted(set(archivos()) | {"manifiesto.tsv"}):
        f = fila(ruta)
        lineas.append("\t".join(_limpio(f[c]) for c in COLUMNAS))
    return "\n".join(lineas) + "\n"


def escribir_tsv():
    MANIFIESTO.write_text(texto_del_manifiesto(), encoding="utf-8")
