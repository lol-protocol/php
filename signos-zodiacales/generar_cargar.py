"""La lectura de los datos con todas sus validaciones: si algo está mal, generar.py no escribe nada."""
import json
import sys
import zodiaco
from generar_exportar import publicos
from generar_rutas import CHANGELOG, DATOS
from generar_validar_anio_nuevo import validar_anio_nuevo
from generar_validar_arboles import validar_arboles
from generar_validar_base import _claves_usadas, _revisar
from generar_validar_changelog import validar_changelog
from generar_validar_espiritus import validar_espiritus
from generar_validar_numerologia import validar_numerologia
from generar_validar_signos import validar_signos


def _terminar(errores):
    sys.exit("Los datos no son válidos:\n  " + "\n  ".join(errores))


def _sin_claves_repetidas(pares):
    """El objeto de unos pares (clave, valor); json se quedaría con la última de dos claves iguales sin decir nada."""
    objeto = dict(pares)
    if len(objeto) != len(pares):
        claves = [clave for clave, _ in pares]
        raise ValueError(f"claves repetidas en un mismo objeto: {sorted({c for c in claves if claves.count(c) > 1})}")
    return objeto


def _leer_json(ruta):
    try:
        return json.loads(ruta.read_text(encoding="utf-8"), object_pairs_hook=_sin_claves_repetidas)
    except ValueError as e:  # también el JSON mal escrito y el que no es UTF-8
        _terminar([f"{ruta.name}: {e}"])


def errores_de_los_datos(datos, anio_nuevo, espiritus, arboles, numerologia, changelog):
    """Los problemas de todos los archivos de datos y del CHANGELOG, juntos (lista vacía si está todo bien)."""
    en_arboles = _claves_usadas(lambda: [e for sistema in zodiaco.SISTEMAS_DE_ARBOLES for e in zodiaco._entradas_de(sistema, arboles)])
    en_numeros = _claves_usadas(lambda: numerologia["numeros"])
    return (_revisar("signos", validar_signos, datos)
            + _revisar("anio-nuevo-lunar", lambda: validar_anio_nuevo(anio_nuevo["fechas"]))
            + _revisar("espiritus", validar_espiritus, espiritus, en_arboles | en_numeros)
            + _revisar("arboles", validar_arboles, arboles, espiritus, en_numeros)
            + _revisar("numerologia", validar_numerologia, numerologia, arboles, espiritus)
            + _revisar("CHANGELOG.md", lambda: validar_changelog(changelog, datos.get("version"))))


def cargar():
    """datos/signos.json, después de validar todos los archivos de datos; con algún problema, los imprime y termina."""
    archivos = [_leer_json(ruta) for ruta in (DATOS, zodiaco.ANIO_NUEVO, zodiaco.ESPIRITUS, zodiaco.ARBOLES, zodiaco.NUMEROLOGIA)]
    errores = errores_de_los_datos(*archivos, CHANGELOG.read_text(encoding="utf-8") if CHANGELOG.exists() else "")
    if errores:
        _terminar(errores)
    return archivos[0]


__all__ = publicos(globals())
