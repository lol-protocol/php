"""Corre todos los validadores sobre los CSV ya leídos: lo que antes hacía el principio de main() en generar-tabla.py."""
import sys

import categorias
import colorimetria
import manifiesto
import revision
from constantes import CONCEPTOS, IDIOMAS
from md import codigos_de
from validadores import (alias_de, validar_alias, validar_anotada, validar_colisiones, validar_completa, validar_culturales,
                         validar_evidencia, validar_lexico, validar_referencias, validar_significados)


def validar_todo(leidos, texto_changelog):
    """Valida los CSV leídos. Devuelve (errores, alias, revisable, version); `texto_changelog` es None si CHANGELOG.md no existe."""
    fallos = colorimetria.autoprueba()
    if fallos:
        sys.exit(f"colorimetria.py: CIEDE2000 no coincide con {len(fallos)} vectores de Sharma et al.: {fallos[:2]}")
    anotada, completa, traducidos, lexico = leidos["anotada"], leidos["completa"], leidos["traducidos"], leidos["lexico"]
    referencias, culturales, gramaticales = leidos["referencias"], leidos["culturales"], leidos["gramaticales"]
    codigos = codigos_de(IDIOMAS)
    errores = []
    validar_anotada(anotada, errores)
    validar_completa(completa, errores)
    validar_significados(traducidos, anotada, errores)
    alias = alias_de(anotada)  # una vez: lo usan la validación, los datos y las 30 páginas por idioma
    validar_alias(anotada, traducidos, errores, alias)
    validar_colisiones(leidos["colisiones_revisadas"], anotada, errores)
    validar_lexico(lexico, anotada, completa, errores)
    ids = validar_referencias(referencias, errores)
    usadas = set()
    validar_evidencia(leidos["evidencia"], anotada, ids, errores, usadas)
    validar_culturales(culturales, anotada, ids, errores, usadas)
    for i in sorted(ids - usadas):
        errores.append(f"referencias.csv: la referencia {i!r} no la usa ningún otro CSV")
    categorias.validar(gramaticales, anotada, lexico, codigos, CONCEPTOS, errores)
    revisable = revision.universo({"idiomas": IDIOMAS, "anotada": anotada, "lexico": lexico, "categorias": gramaticales})
    revision.validar(leidos["revisiones"], codigos, errores)
    version = None
    if texto_changelog is None:
        errores.append("CHANGELOG.md: no existe")
    else:
        version = manifiesto.leer_changelog(texto_changelog, errores)
    return errores, alias, revisable, version


MAXIMO_ERRORES = 30  # cuántos errores se muestran; del resto solo se dice cuántos son


def salir_si_hay_errores(errores):
    if errores:
        sobran = f"\n  ... y {len(errores) - MAXIMO_ERRORES} errores más" if len(errores) > MAXIMO_ERRORES else ""
        sys.exit("Errores en los CSV:\n  " + "\n  ".join(errores[:MAXIMO_ERRORES]) + sobran)
