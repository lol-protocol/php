#!/usr/bin/env python3
"""Genera las ilustraciones SVG y las fichas por idioma desde datos/signos.json.

Uso:
  python3 generar.py              escribe constelaciones/, constelaciones-sin-fondo/, por-idioma/, revision/,
                                  galeria.html y datos/vectores.json (solo los archivos que cambian)
  python3 generar.py --comprobar  falla si lo committeado no está al día

Es también la fachada de los módulos generar_*.py: las pruebas leen todo desde aquí (generar.validar_signos, generar.ficha_de…).
"""
import sys
from xml.etree import ElementTree
from generar_rutas import *  # noqa: F401,F403
from generar_constantes import *  # noqa: F401,F403
from generar_validar_base import *  # noqa: F401,F403
from generar_validar_textos import *  # noqa: F401,F403
from generar_validar_changelog import *  # noqa: F401,F403
from generar_validar_espiritus import *  # noqa: F401,F403
from generar_validar_arboles import *  # noqa: F401,F403
from generar_validar_numerologia import *  # noqa: F401,F403
from generar_validar_anio_nuevo import *  # noqa: F401,F403
from generar_validar_figuras import *  # noqa: F401,F403
from generar_validar_signos import *  # noqa: F401,F403
from generar_cargar import *  # noqa: F401,F403
from generar_textos import *  # noqa: F401,F403
from generar_svg import *  # noqa: F401,F403
from generar_fichas_base import *  # noqa: F401,F403
from generar_fichas_secciones import *  # noqa: F401,F403
from generar_fichas import *  # noqa: F401,F403
from generar_galeria_plantilla import *  # noqa: F401,F403
from generar_galeria import *  # noqa: F401,F403
from generar_vectores_casos import *  # noqa: F401,F403
from generar_vectores import *  # noqa: F401,F403
# Lo privado que prueban las pruebas, y lo que usa este archivo dicho por su nombre.
from generar_cargar import cargar
from generar_constantes import IDIOMAS
from generar_fichas import ficha_de, indice_de
from generar_galeria import galeria_de
from generar_galeria_plantilla import GALERIA
from generar_rutas import RAIZ, SALIDA_MD, SALIDA_REVISION, SALIDA_SVG, SALIDA_SVG_SIN_FONDO, VECTORES
from generar_svg import ilustraciones, svg_de, svg_sin_fondo
from generar_textos import paquete_de_revision
from generar_validar_textos import _errores_de_glosario, _errores_de_terminos, _errores_de_traducciones  # noqa: F401
from generar_vectores import vectores_de
from generar_vectores_casos import _claves_de_arboles  # noqa: F401

CARPETAS = (SALIDA_SVG, SALIDA_SVG_SIN_FONDO, SALIDA_MD, SALIDA_REVISION)


def esperados(datos):
    """{ruta: texto} de cada archivo generado."""
    archivos = {SALIDA_MD / "README.md": indice_de(datos), VECTORES: vectores_de(datos), GALERIA: galeria_de(datos)}
    for codigo in IDIOMAS:
        archivos[SALIDA_MD / f"{codigo}.md"] = ficha_de(datos, codigo)
        archivos[SALIDA_REVISION / f"{codigo}.csv"] = paquete_de_revision(datos, codigo)
    for s in datos["signos"]:
        if "constelacion" not in s:
            continue
        for ident, dibujo in ilustraciones(s):
            archivos[SALIDA_SVG / f"{ident}.svg"] = svg_de(dibujo)
            archivos[SALIDA_SVG_SIN_FONDO / f"{ident}.svg"] = svg_sin_fondo(dibujo)
    return archivos


def sobrantes(archivos):
    """Archivos de las carpetas generadas que ya nadie genera."""
    return sorted(
        str(p.relative_to(RAIZ))
        for carpeta in CARPETAS
        if carpeta.exists()
        for p in carpeta.iterdir()
        if p.is_file() and p not in archivos
    )


def desactualizados(archivos):
    """Las rutas de {ruta: texto} cuyo contenido es distinto del que hay (o que no existen).

    Compara bytes: así también cuenta un archivo con finales de línea de Windows.
    """
    return [ruta for ruta, texto in archivos.items() if not ruta.exists() or ruta.read_bytes() != texto.encode("utf-8")]


def escribir_los_que_cambian(archivos):
    """Escribe los archivos desactualizados, siempre en UTF-8 con LF (también en Windows), y devuelve cuántos."""
    rutas = desactualizados(archivos)
    for ruta in rutas:
        ruta.write_bytes(archivos[ruta].encode("utf-8"))
    return len(rutas)


def comprobar(archivos):
    """Dice qué está desactualizado o sobra y devuelve el código de salida: 0 si está todo al día."""
    for ruta, texto in archivos.items():
        if ruta.suffix == ".svg":
            ElementTree.fromstring(texto)
    problemas = {
        "Desactualizados (ejecuta python3 generar.py):": [str(r.relative_to(RAIZ)) for r in desactualizados(archivos)],
        "Sobran (ya no los genera generar.py; bórralos):": sobrantes(archivos),
    }
    for titulo, rutas in problemas.items():
        if rutas:
            print("\n  ".join([titulo, *rutas]))
    if any(problemas.values()):
        return 1
    print("Todo al día.")
    return 0


def main():
    argumentos = sys.argv[1:]
    # Sin esto, una errata en --comprobar escribiría los archivos en vez de comprobarlos.
    if argumentos not in ([], ["--comprobar"]):
        sys.exit("Uso: python3 generar.py [--comprobar]")
    archivos = esperados(cargar())
    if argumentos:
        return comprobar(archivos)
    for carpeta in CARPETAS:
        carpeta.mkdir(exist_ok=True)
    escritos = escribir_los_que_cambian(archivos)
    print(f"Escritos {escritos} de {len(archivos)} archivos (los demás ya estaban al día).")
    return 0


if __name__ == "__main__":
    sys.exit(main())
