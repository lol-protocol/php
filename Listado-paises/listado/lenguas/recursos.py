"""Lectores de los recursos de cada lengua: Universal Dependencies, MasakhaPOS y Common Crawl."""
import re
from pathlib import Path

from listado.comun import filas_csv

CRAWL = "CC-MAIN-2026-39"


def leer_codigos_ud(ruta):
    """codes_and_flags.yaml de UD -> nombre de la lengua -> código ISO 639-3."""
    codigos, lengua = {}, None
    for linea in Path(ruta).read_text(encoding="utf-8").splitlines():
        if re.match(r"^\S.*:$", linea):
            lengua = linea[:-1]
        elif lengua and (m := re.match(r"^  (iso3|lcode): (\S+)$", linea)):
            # iso3 manda; lcode solo si la lengua no tiene iso3
            if m.group(1) == "iso3" or lengua not in codigos:
                codigos[lengua] = m.group(2)
    return codigos


def palabras_ud(carpeta, codigos_ud):
    """código ISO 639-3 -> [palabras, treebanks], desde los stats.xml de los treebanks."""
    datos = {}
    for archivo in sorted(Path(carpeta).glob("UD_*.xml")):
        lengua = archivo.stem[3:].split("-")[0].replace("_", " ")
        texto = archivo.read_text(encoding="utf-8")
        bloque = re.search(r"<total>(.*?)</total>", texto, re.S)
        if not bloque:
            raise SystemExit(f"{archivo.name}: no tiene el bloque <total> de los stats.xml de UD")
        total = bloque.group(1)
        cuenta = re.search(r"<words>(\d+)</words>", total) or re.search(r"<tokens>(\d+)</tokens>", total)
        if not cuenta:
            raise SystemExit(f"{archivo.name}: su <total> no tiene <words> ni <tokens>")
        if lengua not in codigos_ud:
            raise SystemExit(f"{archivo.name}: la lengua «{lengua}» no está en el archivo de códigos de UD")
        par = datos.setdefault(codigos_ud[lengua], [0, 0])
        par[0] += int(cuenta.group(1))
        par[1] += 1
    return datos


def palabras_masakhapos(carpeta):
    """código ISO 639-3 -> palabras etiquetadas (líneas «palabra ETIQUETA») de MasakhaPOS."""
    datos = {}
    for archivo in sorted(Path(carpeta).glob("*/*.txt")):
        lineas = archivo.read_text(encoding="utf-8").splitlines()
        datos[archivo.parent.name] = datos.get(archivo.parent.name, 0) + sum(
            1 for linea in lineas if len(linea.split()) >= 2)
    return datos


def paginas_web(ruta):
    """código ISO 639-3 -> porcentaje de páginas del rastreo CRAWL de Common Crawl."""
    return {fila["primary_language"]: float(fila["%pages/crawl"])
            for fila in filas_csv(ruta) if fila["crawl"] == CRAWL}
