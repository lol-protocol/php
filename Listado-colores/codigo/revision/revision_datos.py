"""Datos de la revisión por hablantes nativos: columnas, alcances, veredictos y huellas de lo revisable. @deprecated desde el 2026-11-12 (la revisión por hablantes nativos no se mantiene; ver revision.py)."""
from cobertura import ORIGEN_IA
from md import codigos_de


COLUMNAS = ["idioma", "alcance", "elemento", "veredicto", "revisor", "fecha", "huella", "nota"]


# alcance -> qué se revisa. El elemento es el id del color CSS (nombres, significados) o el concepto (lexico, categorias).
ALCANCES = {
    "nombres": "el nombre del color en el idioma (colores.csv)",
    "significados": "los significados psicológico y místico en el idioma (colores.csv y significados-idiomas.csv)",
    "lexico": "las formas del léxico básico de un concepto en el idioma (lexico-basico.csv)",
    "categorias": "las categorías gramaticales de un concepto en el idioma (categorias.csv)",
}


# veredicto -> qué quiere decir.
VEREDICTOS = {
    "correcto": "la revisión no encontró nada que cambiar",
    "corregir": "hay una corrección propuesta en `nota`, todavía sin aplicar a los CSV",
    "corregido": "la corrección propuesta ya está aplicada a los CSV",
    "dudoso": "el revisor no está seguro y deja constancia en `nota`",
}


MARCA_DATOS = "/*DATOS*/null"


# @deprecated desde la 2.0.0: ningún módulo ni prueba lo usa (situacion() separa validados y con dudas). Se conserva como referencia.
CONTAN = ("correcto", "corregir", "dudoso", "corregido")  # todos los veredictos dejan constancia de que alguien miró


def huella(texto):
    """Suma FNV-1a de 32 bits del texto en UTF-8, en 8 cifras hexadecimales: cambia si cambia lo revisado.

    No es criptográfica ni hace falta que lo sea: solo detecta que el dato ya no es el que vio el revisor.
    """
    h = 0x811C9DC5
    for byte in texto.encode("utf-8"):
        h = ((h ^ byte) * 0x01000193) & 0xFFFFFFFF
    return f"{h:08x}"


def huellas(d):
    """{(idioma, alcance): {elemento: huella}} del contenido que ve el revisor, ahora mismo."""
    codigos = codigos_de(d["idiomas"])
    lexico, categorias = {}, {}
    for f in d["lexico"]:
        # La marca de propuesta de IA no es parte de lo que se revisa: quitarla al confirmar el lema no debe caducar la revisión.
        rasgos = "" if f["rasgos"] == ORIGEN_IA else f["rasgos"]
        lexico.setdefault((f["idioma"], f["concepto"]), []).append(f"{f['forma']}\t{f['tipo']}\t{rasgos}")
    for f in d["categorias"]:
        categorias.setdefault((f["idioma"], f["concepto"]), []).append(
            f"{f['forma']}\t{f['categoria']}\t{f['ocurrencia']}\t{f['ejemplo']}")
    resultado = {}
    for codigo in codigos:
        resultado[(codigo, "nombres")] = {
            f["nombre_ingles"]: huella(f["forma_natural_en"] if codigo == "en" else f[f"nombre_{codigo}"]) for f in d["anotada"]}
        resultado[(codigo, "significados")] = {
            f["nombre_ingles"]: huella("\n".join(d["significados"][(codigo, f["nombre_ingles"])] if codigo != "es"
                                                 else (f["significado_psicologico"], f["significado_mistico"])))
            for f in d["anotada"]}
    for (codigo, concepto), lineas in lexico.items():
        resultado.setdefault((codigo, "lexico"), {})[concepto] = huella("\n".join(lineas))
    for (codigo, concepto), lineas in categorias.items():
        resultado.setdefault((codigo, "categorias"), {})[concepto] = huella("\n".join(lineas))
    return resultado


def universo(d):
    """{(idioma, alcance): [elementos]} de lo que se puede revisar, en el orden de los CSV."""
    codigos = codigos_de(d["idiomas"])
    colores = [f["nombre_ingles"] for f in d["anotada"]]
    resultado = {}
    for codigo in codigos:
        resultado[(codigo, "nombres")] = colores
        resultado[(codigo, "significados")] = colores
    for alcance, filas in (("lexico", d["lexico"]), ("categorias", d["categorias"])):
        for f in filas:
            conceptos = resultado.setdefault((f["idioma"], alcance), [])
            if f["concepto"] not in conceptos:
                conceptos.append(f["concepto"])
    return resultado


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
