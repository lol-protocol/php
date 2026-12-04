#!/usr/bin/env python3
"""Genera las ilustraciones SVG y las fichas por idioma desde datos/signos.json.

Uso:
  python3 generar.py              escribe constelaciones/, constelaciones-sin-fondo/ y por-idioma/
  python3 generar.py --comprobar  falla si lo committeado no está al día
"""
import csv
import io
import sys
from xml.etree import ElementTree
import zodiaco
from generar_constantes import IDIOMAS
from generar_fichas import ficha_de, indice_de
from generar_galeria import galeria_de
from generar_galeria_plantilla import GALERIA
from generar_rutas import RAIZ, SALIDA_MD, SALIDA_REVISION, SALIDA_SVG, SALIDA_SVG_SIN_FONDO, VECTORES
from generar_svg import cargar, ilustraciones, svg_de, svg_sin_fondo
from generar_vectores import vectores_de
from generar_manifiesto import MANIFIESTO, manifiesto_de
from generar_rutas import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_constantes import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_validar_base import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_validar_espiritus import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_validar_arboles import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_validar import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_svg import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_fichas_base import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_fichas_secciones import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_fichas import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_galeria_plantilla import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_galeria import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_vectores_casos import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_vectores import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_manifiesto import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from generar_validar_base import _fecha_valida  # noqa: F401
from generar_validar_base import _fecha_iso_valida  # noqa: F401
from generar_validar_base import _errores_de_traducciones  # noqa: F401
from generar_validar_base import _errores_de_terminos  # noqa: F401
from generar_validar_base import _errores_de_glosario  # noqa: F401
from generar_validar_base import _errores_de_palabras_repetidas  # noqa: F401
from generar_validar_base import _errores_de_ficha  # noqa: F401
from generar_validar_arboles import _dias_del_anio  # noqa: F401
from generar_validar import _errores_de_figura  # noqa: F401
from generar_svg import _figura_y_estrellas  # noqa: F401
from generar_svg import _radios  # noqa: F401
from generar_fichas_base import _dia  # noqa: F401
from generar_fichas_base import _rango  # noqa: F401
from generar_fichas_base import _fila  # noqa: F401
from generar_galeria_plantilla import _PLANTILLA_GALERIA  # noqa: F401
from generar_vectores_casos import _consultas_por_nombre  # noqa: F401
from generar_vectores_casos import _dias_del_anio_bisiesto  # noqa: F401
from generar_vectores_casos import _claves_de_arboles  # noqa: F401


def textos_de(datos):
    """(dónde, idioma, texto) de cada texto traducido del proyecto, en todos los archivos de datos.

    Es la lista que recorren las pruebas de alfabetos y los paquetes de revisión: si un archivo de datos nuevo
    trae textos traducidos, hay que añadirlos aquí para que entren en los dos.
    """
    for s in datos["signos"]:
        for campo in ("nombres", "descripciones", "descripciones_largas"):
            for codigo, texto in s[campo].items():
                yield f"{s['id']}/{campo}", codigo, texto
    for clave, por_idioma in datos["terminos"].items():
        for codigo, texto in por_idioma.items():
            yield f"terminos/{clave}", codigo, texto
    esp = zodiaco.cargar_espiritus()
    for grupo in ("terminos", "cualidades"):
        for clave, por_idioma in esp[grupo].items():
            if clave != "separador":
                for codigo, texto in por_idioma.items():
                    yield f"espiritus/{grupo}/{clave}", codigo, texto
    arb = zodiaco.cargar_arboles()
    for grupo in ("terminos", "rasgos"):
        for clave, por_idioma in arb[grupo].items():
            if clave != "separador":
                for codigo, texto in por_idioma.items():
                    yield f"arboles/{grupo}/{clave}", codigo, texto
    for clave, a in arb["arboles"].items():
        for codigo, texto in a["nombres"].items():
            yield f"arboles/arboles/{clave}", codigo, texto
    for clave, por_idioma in zodiaco.cargar_numerologia()["terminos"].items():
        if clave != "separador":
            for codigo, texto in por_idioma.items():
                yield f"numerologia/terminos/{clave}", codigo, texto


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


def esperados(datos):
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
    archivos[MANIFIESTO] = manifiesto_de(archivos)
    return archivos


def sobrantes(archivos):
    """Archivos de las carpetas generadas que ya nadie genera."""
    return sorted(
        str(p.relative_to(RAIZ))
        for carpeta in (SALIDA_SVG, SALIDA_SVG_SIN_FONDO, SALIDA_MD, SALIDA_REVISION)
        if carpeta.exists()
        for p in carpeta.iterdir()
        if p.is_file() and p not in archivos
    )


def escribir_los_que_cambian(archivos):
    """Escribe los archivos de {ruta: texto} cuyo contenido es distinto del que hay (o que no existen) y devuelve cuántos."""
    escritos = 0
    for ruta, texto in archivos.items():
        if ruta.exists() and ruta.read_text(encoding="utf-8") == texto:
            continue
        ruta.write_text(texto, encoding="utf-8")
        escritos += 1
    return escritos


def main():
    archivos = esperados(cargar())
    if "--comprobar" in sys.argv:
        for ruta, texto in archivos.items():
            if ruta.suffix == ".svg":
                ElementTree.fromstring(texto)
        malos = [
            str(ruta.relative_to(RAIZ))
            for ruta, texto in archivos.items()
            if not ruta.exists() or ruta.read_text(encoding="utf-8") != texto
        ]
        sobra = sobrantes(archivos)
        if malos or sobra:
            if malos:
                print("Desactualizados (ejecuta python3 generar.py):")
                for ruta in malos:
                    print(f"  {ruta}")
            if sobra:
                print("Sobran (ya no los genera generar.py; bórralos):")
                for ruta in sobra:
                    print(f"  {ruta}")
            return 1
        print("Todo al día.")
        return 0
    for carpeta in (SALIDA_SVG, SALIDA_SVG_SIN_FONDO, SALIDA_MD, SALIDA_REVISION):
        carpeta.mkdir(exist_ok=True)
    escritos = escribir_los_que_cambian(archivos)
    print(f"Escritos {escritos} de {len(archivos)} archivos (los demás ya estaban al día).")
    return 0


if __name__ == "__main__":
    sys.exit(main())
