"""La lectura de los datos con todas sus validaciones: si algo está mal, generar.py no escribe nada."""
import json
import sys
import zodiaco
from generar_exportar import publicos
from generar_rutas import CHANGELOG, DATOS
from generar_validar import validar
from generar_validar_arboles import validar_arboles
from generar_validar_base import _revisar, validar_changelog
from generar_validar_espiritus import validar_anio_nuevo, validar_espiritus, validar_numerologia


def _leer_json(ruta):
    with ruta.open(encoding="utf-8") as f:
        return json.load(f)


def errores_de_los_datos(datos, anio_nuevo, espiritus, arboles, numerologia, changelog):
    """Los problemas de todos los archivos de datos y del CHANGELOG, juntos (lista vacía si está todo bien)."""
    return (_revisar("signos", validar, datos)
            + _revisar("anio-nuevo-lunar", lambda: validar_anio_nuevo(anio_nuevo["fechas"]))
            + _revisar("espiritus", validar_espiritus, espiritus)
            + _revisar("arboles", validar_arboles, arboles, espiritus)
            + _revisar("numerologia", validar_numerologia, numerologia, arboles, espiritus)
            + _revisar("CHANGELOG.md", lambda: validar_changelog(changelog, datos.get("version"))))


def cargar():
    """datos/signos.json, después de validar todos los archivos de datos; con algún problema, los imprime y termina."""
    datos = _leer_json(DATOS)
    errores = errores_de_los_datos(
        datos, _leer_json(zodiaco.ANIO_NUEVO), zodiaco.cargar_espiritus(), zodiaco.cargar_arboles(), zodiaco.cargar_numerologia(),
        CHANGELOG.read_text(encoding="utf-8") if CHANGELOG.exists() else "")
    if errores:
        sys.exit("Los datos no son válidos:\n  " + "\n  ".join(errores))
    return datos


__all__ = publicos(globals())
