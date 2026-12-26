"""Validación de CHANGELOG.md."""
import re
from generar_exportar import publicos
from generar_validar_base import _fecha_iso_valida


def validar_changelog(texto, version):
    """Problemas de CHANGELOG.md respecto de la versión de los datos (lista vacía si está bien)."""
    entradas = re.findall(r"^## \[(\d+\.\d+\.\d+)\] - (\d{4}-\d{2}-\d{2})$", texto, re.MULTILINE)
    if not entradas:
        return ["CHANGELOG.md: no tiene ninguna entrada «## [X.Y.Z] - AAAA-MM-DD»"]
    errores = []
    if entradas[0][0] != version:
        errores.append(f"CHANGELOG.md: la entrada más reciente es {entradas[0][0]} y datos/signos.json dice {version}")
    versiones = [tuple(map(int, v.split("."))) for v, _ in entradas]
    if versiones != sorted(versiones, reverse=True) or len(set(versiones)) != len(versiones):
        errores.append("CHANGELOG.md: las versiones tienen que ir de la más nueva a la más vieja, sin repetir")
    for _, fecha in entradas:
        if not _fecha_iso_valida(fecha):
            errores.append(f"CHANGELOG.md: la fecha {fecha} no existe")
    return errores


__all__ = publicos(globals())
