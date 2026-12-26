"""Validación de las fechas del Año Nuevo lunar."""
import datetime
from generar_exportar import publicos
from generar_validar_base import _fecha_iso_valida

_ANIOS = (1900, 2099)  # los que trae la tabla del Año Nuevo lunar


def validar_anio_nuevo(fechas):
    """Problemas de datos/anio-nuevo-lunar.json: {año: "AAAA-MM-DD"} (lista vacía si está bien)."""
    errores = []
    try:
        anios = sorted(int(a) for a in fechas)
    except ValueError:
        return ["anio-nuevo-lunar: hay un año que no es un número"]
    if anios != list(range(_ANIOS[0], _ANIOS[1] + 1)):
        errores.append(f"anio-nuevo-lunar: faltan o sobran años (son todos los de {_ANIOS[0]} a {_ANIOS[1]})")
    anterior = None
    for anio in anios:
        # fromisoformat() también admite «20260217», pero el port a PHP compara las fechas como texto: solo vale AAAA-MM-DD.
        if not _fecha_iso_valida(fechas.get(str(anio))):
            errores.append(f"anio-nuevo-lunar/{anio}: la fecha no es AAAA-MM-DD")
            continue
        dia = datetime.date.fromisoformat(fechas[str(anio)])
        if not (dia.year == anio and datetime.date(anio, 1, 21) <= dia <= datetime.date(anio, 2, 20)):
            errores.append(f"anio-nuevo-lunar/{anio}: {dia} no cae entre el 21/01 y el 20/02 de su año")
        if anterior and anterior.year == anio - 1 and not 353 <= (dia - anterior).days <= 385:
            errores.append(f"anio-nuevo-lunar/{anio}: un año lunar dura entre 353 y 385 días")
        anterior = dia
    return errores


__all__ = publicos(globals())
