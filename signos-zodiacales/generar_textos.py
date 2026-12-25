"""Todos los textos traducidos del proyecto y los paquetes de revisión por idioma."""
import csv
import io
import zodiaco
from generar_exportar import publicos


def _de_un_grupo(donde, grupo):
    """(dónde/clave, idioma, texto) de un bloque {clave: {idioma: texto}}; el separador de las listas no es un texto que revisar."""
    for clave, por_idioma in grupo.items():
        if clave != "separador":
            for codigo, texto in por_idioma.items():
                yield f"{donde}/{clave}", codigo, texto


def textos_de(datos):
    """(dónde, idioma, texto) de cada texto traducido del proyecto, en todos los archivos de datos.

    Es la lista que recorren las pruebas de alfabetos y los paquetes de revisión: si un archivo de datos nuevo
    trae textos traducidos, hay que añadirlos aquí para que entren en los dos.
    """
    for s in datos["signos"]:
        yield from _de_un_grupo(s["id"], {campo: s[campo] for campo in ("nombres", "descripciones", "descripciones_largas")})
    yield from _de_un_grupo("terminos", datos["terminos"])
    esp, arb = zodiaco.cargar_espiritus(), zodiaco.cargar_arboles()
    yield from _de_un_grupo("espiritus/terminos", esp["terminos"])
    yield from _de_un_grupo("espiritus/cualidades", esp["cualidades"])
    yield from _de_un_grupo("arboles/terminos", arb["terminos"])
    yield from _de_un_grupo("arboles/rasgos", arb["rasgos"])
    yield from _de_un_grupo("arboles/arboles", {clave: a["nombres"] for clave, a in arb["arboles"].items()})
    yield from _de_un_grupo("numerologia/terminos", zodiaco.cargar_numerologia()["terminos"])


def paquete_de_revision(datos, codigo):
    """revision/<idioma>.csv: todos los textos de un idioma, lado a lado con el español y el inglés, para una persona nativa.

    Columnas: donde (la clave del texto en los datos), es, en, texto (el del idioma), correccion y nota, las dos
    últimas vacías para que quien revise las rellene. En español e inglés, la columna «texto» repite la suya y
    se revisa igual. Es un archivo generado: las correcciones se aplican en datos/*.json, no aquí.
    """
    por_clave = {}
    for donde, idioma, texto in textos_de(datos):
        por_clave.setdefault(donde, {})[idioma] = texto
    salida = io.StringIO()
    w = csv.writer(salida, lineterminator="\n")
    w.writerow(["donde", "es", "en", "texto", "correccion", "nota"])
    for donde, textos in por_clave.items():
        w.writerow([donde, textos["es"], textos["en"], textos[codigo], "", ""])
    return salida.getvalue()


__all__ = publicos(globals())
