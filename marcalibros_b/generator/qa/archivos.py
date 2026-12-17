"""Comprobaciones de los archivos generados: peso, formato y SVG bien formados."""
from pathlib import Path

from PIL import Image

import xml.etree.ElementTree as ET
from nucleo.escena import ALTO, ANCHO


MAX_SVG_BYTES = 24 * 1024  # 10 KB sin frase; con frase, los contornos de los glifos añaden unos 5 KB (hasta 11 KB con escrituras no latinas)


MAX_JPG_BYTES = 150 * 1024


MAX_JPG_ALTA_BYTES = 600 * 1024  # a 400×2800 (el grano pesa)


NS_SVG = "{http://www.w3.org/2000/svg}"


XMLNS = 'xmlns="http://www.w3.org/2000/svg"'


def validar_svg(ruta: Path):
    errores = []
    if ruta.stat().st_size > MAX_SVG_BYTES:
        errores.append(f"pesa más de {MAX_SVG_BYTES // 1024} KB")
    try:
        raiz = ET.parse(ruta).getroot()
    except ET.ParseError as e:
        return [f"XML inválido: {e}"]
    if raiz.tag != NS_SVG + "svg":
        errores.append("la raíz no es <svg>")
    if raiz.get("viewBox") != f"0 0 {ANCHO} {ALTO}":
        errores.append(f"viewBox incorrecto: {raiz.get('viewBox')}")
    if "http" in ruta.read_text(encoding="utf-8").replace(XMLNS, ""):
        errores.append("contiene una referencia externa")
    return errores


def validar_jpg(ruta: Path, densidad: int = 1):
    errores = []
    limite = MAX_JPG_BYTES if densidad == 1 else MAX_JPG_ALTA_BYTES
    if ruta.stat().st_size > limite:
        errores.append(f"pesa más de {limite // 1024} KB")
    with Image.open(ruta) as im:
        if im.format != "JPEG":
            errores.append(f"formato {im.format}, esperado JPEG")
        if im.size != (ANCHO * densidad, ALTO * densidad):
            errores.append(f"tamaño {im.size}, esperado {(ANCHO * densidad, ALTO * densidad)}")
        if im.info.get("exif"):
            errores.append("contiene metadatos EXIF")
    return errores
