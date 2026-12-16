"""Arma el diccionario de datos `d` y el texto de cada archivo generado: lo que antes hacía el final de main() en generar-tabla.py."""
import re
import sys

import ambiguedad
import auditoria
import categorias
import cobertura
import manifiesto
import revision
from cercania import texto_completa
from construccion_exportes import entradas_del_manifiesto, exportes_de_maquina
from constantes import CONCEPTOS, IDIOMAS
from paginas import indice_idiomas, pagina_idioma, referencias_md, tabla_readme
from validadores import hex_cotidiano_de_concepto, hex_de_concepto

INICIO = "<!-- tabla:inicio -->"
FIN = "<!-- tabla:fin -->"


def construir_datos(anotada, completa, traducidos, lexico, referencias, evidencia_filas, culturales, gramaticales, alias, cercanias):
    """El diccionario `d` que reciben exportes.py, revision.py y los informes, a partir de los CSV ya leídos y validados.

    Un solo lugar: pruebas/ lo usa también, para no armar una copia que se desfase de la de main().
    """
    return {
        "idiomas": IDIOMAS, "anotada": anotada, "completa": completa, "cercanias": cercanias,
        "significados": {(f["idioma"], f["nombre_ingles"]): (f["significado_psicologico"], f["significado_mistico"])
                         for f in traducidos},
        "lexico": lexico, "referencias": referencias, "evidencia": {f["nombre_ingles"]: f for f in evidencia_filas},
        "culturales": culturales, "categorias": gramaticales, "alias": alias,
        "hex_concepto": {c: hex_de_concepto(c, anotada, completa) for c in CONCEPTOS},
        "hex_cotidiano": {c: hex_cotidiano_de_concepto(c, completa, anotada) for c in CONCEPTOS},
    }


def _exportes_de(datos):
    """Los exportes de máquina (colores.jsonl, gazetteer, patrones de spaCy y léxico UD) por separado, ya calculados."""
    filas_gazetteer = exportes.filas_gazetteer(datos)  # ordenarlas cuesta: una vez para el TSV, los patrones y el informe
    return {"filas_gazetteer": filas_gazetteer, "jsonl": exportes.colores_jsonl(datos),
            "tsv": exportes.gazetteer_tsv(datos, filas_gazetteer), "patrones": exportes.spacy_patrones(datos, filas_gazetteer),
            "lexico_ud": exportes.lexico_ud(datos)}


def patron_del_readme(texto):
    """La expresión que encuentra la tabla del README entre sus marcadores. Sale con error si faltan.

    Cada marcador debe ocupar una línea entera: así no coincide con menciones en la prosa.
    """
    patron = re.compile(r"^" + re.escape(INICIO) + r"$.*?^" + re.escape(FIN) + r"$", re.S | re.M)
    if not patron.search(texto):
        sys.exit(f"README.md: faltan los marcadores {INICIO} y {FIN}")
    return patron


def archivos_generados(rutas, leidos, datos, revisable, huellas_actuales, version, texto_readme):
    """Todos los archivos que genera el programa: {ruta: contenido}. `rutas` es el diccionario de rutas de generar-tabla.py."""
    anotada, completa, lexico, gramaticales = leidos["anotada"], leidos["completa"], leidos["lexico"], leidos["gramaticales"]
    cercanias = datos["cercanias"]
    completa_texto = texto_completa(completa, cercanias)
    maquina = exportes_de_maquina(datos)
    entradas, exportados = entradas_del_manifiesto(rutas, leidos, completa_texto, maquina)
    carpeta_exportes = rutas["DIR_EXPORTES"]
    generados = {
        rutas["README"]: patron_del_readme(texto_readme).sub(lambda _: f"{INICIO}\n{tabla_readme(anotada, datos['evidencia'])}\n{FIN}", texto_readme),
        rutas["INDICE"]: indice_idiomas(anotada),
        rutas["REFS_MD"]: referencias_md(leidos["referencias"]),
        rutas["AMBIGUEDAD"]: ambiguedad.informe(maquina["filas_gazetteer"], IDIOMAS),
        rutas["AUDITORIA"]: auditoria.informe(completa),
        rutas["CATEGORIAS_MD"]: categorias.informe(gramaticales, IDIOMAS),
        rutas["COBERTURA"]: cobertura.informe(IDIOMAS, anotada, lexico, gramaticales, CONCEPTOS, datos["hex_concepto"]),
        rutas["REVISIONES_MD"]: revision.informe(leidos["revisiones"], revisable, IDIOMAS, huellas_actuales),
        rutas["COMPLETA"]: completa_texto,
        carpeta_exportes / "colores.jsonl": maquina["jsonl"],
        carpeta_exportes / "gazetteer.tsv": maquina["tsv"],
        carpeta_exportes / "lexico-ud.tsv": maquina["lexico_ud"],
        carpeta_exportes / "manifiesto.json": manifiesto.manifiesto(version, [c for c, _ in IDIOMAS], entradas, exportados),
    }
    for codigo, texto in maquina["patrones"].items():
        generados[carpeta_exportes / "spacy" / f"{codigo}.jsonl"] = texto
    for codigo, etiqueta in IDIOMAS:
        generados[rutas["DIR_IDIOMAS"] / f"{codigo}.md"] = pagina_idioma(
            codigo, etiqueta, anotada, datos["significados"], lexico, completa, datos["evidencia"], leidos["culturales"], datos["alias"])
    return generados


def resumen_de(leidos):
    """La frase de cuentas que cierra la ejecución."""
    return (f"{len(leidos['anotada'])} colores anotados en {len(IDIOMAS)} idiomas, "
            f"{len(leidos['traducidos'])} significados traducidos, {len(leidos['lexico'])} formas de léxico básico, "
            f"{len(leidos['culturales'])} matices culturales, {len(leidos['referencias'])} referencias y {len(leidos['completa'])} nombres completos")
