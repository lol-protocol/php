"""Validación de espíritus, numerología y año nuevo."""
import datetime
import re
import zodiaco
from generar_constantes import TERMINOS_DE_ESPIRITUS, TERMINOS_DE_NUMEROLOGIA
from generar_exportar import publicos
from generar_validar_base import (
    _errores_de_estructura, _errores_de_ficha, _errores_de_glosario, _errores_de_sobrantes, _errores_de_terminos, _fecha_iso_valida, _revisar,
)

_CAMPOS_DE_ANGEL = {"numero", "id", "nombre", "alias", "cualidades"}


def _errores_de_demonio(donde, e):
    """Problemas de lo que solo lleva un demonio: los rangos y las legiones."""
    errores = []
    rangos, legiones = e.get("rangos"), e.get("legiones")
    if not rangos or not set(rangos) <= set(zodiaco.RANGOS) or len(set(rangos)) != len(rangos):
        errores.append(f"{donde}: rangos tiene que ser una lista sin repetir de {zodiaco.RANGOS}")
    if legiones is not None and (isinstance(legiones, bool) or not isinstance(legiones, int) or legiones < 1):
        errores.append(f"{donde}: legiones es un entero positivo o null")
    return errores


def _errores_de_nombres(donde, e, quien, claves_de_nombre):
    """Problemas del nombre y los alias; `claves_de_nombre` apunta de quién es cada nombre, porque ninguno puede ser de dos."""
    alias = e.get("alias", [])
    if not isinstance(alias, list) or not all(isinstance(x, str) and zodiaco.clave_de_nombre(x) for x in alias):
        return [f"{donde}: alias es una lista de nombres"]
    errores = []
    for nombre in [str(e.get("nombre", "")), *alias]:
        duenio = claves_de_nombre.setdefault(zodiaco.clave_de_nombre(nombre), quien)
        if duenio != quien:
            errores.append(f"{donde}: el nombre {nombre!r} ya es de {duenio}")
    return errores


def _errores_de_espiritu(donde, tipo, e, glosario, usadas, claves_de_nombre):
    """Problemas de un ángel o un demonio."""
    errores = []
    if not re.fullmatch(r"[a-z]+(-[a-z]+)?", str(e.get("id", ""))) or not str(e.get("nombre", "")).strip():
        errores.append(f"{donde}: id (minúsculas) o nombre no válidos")
    cualidades = e.get("cualidades", [])
    usadas.update(cualidades)
    errores += _errores_de_ficha(donde, cualidades, glosario, "cualidades", "la cualidad", "el glosario")
    if tipo == "demonios":
        errores += _errores_de_demonio(donde, e)
    elif not set(e) <= _CAMPOS_DE_ANGEL or "cualidades" not in e:
        errores.append(f"{donde}: un ángel solo lleva numero, id, nombre, alias (opcional) y cualidades")
    return errores + _errores_de_nombres(donde, e, (tipo, e.get("numero")), claves_de_nombre)


def _errores_de_numeracion(donde, lista):
    """Problemas de una de las dos listas: los 72 en orden y sin ids repetidos."""
    errores = []
    if [e.get("numero") for e in lista] != list(range(1, 73)):
        errores.append(f"{donde}: tienen que ser 72, numerados del 1 al 72 en orden")
    ids = [e.get("id") for e in lista]
    if len(set(ids)) != len(ids):
        errores.append(f"{donde}: ids repetidos")
    return errores


def validar_espiritus(esp):
    """Devuelve la lista de problemas de datos/espiritus.json (vacía si está bien)."""
    errores = _errores_de_estructura("espiritus", esp, {"terminos": dict, "cualidades": dict, "angeles": list, "demonios": list})
    if errores:
        return errores
    glosario = esp["cualidades"]
    errores = (_revisar("espiritus/terminos", _errores_de_terminos, "espiritus/terminos", esp["terminos"], TERMINOS_DE_ESPIRITUS)
               + _revisar("espiritus/cualidades", _errores_de_glosario, "espiritus/cualidades", glosario))
    usadas, claves_de_nombre = set(), {}
    for tipo in ("angeles", "demonios"):
        errores += _revisar(f"espiritus/{tipo}", _errores_de_numeracion, f"espiritus/{tipo}", esp[tipo])
        for n, e in enumerate(esp[tipo], 1):
            donde = f"espiritus/{tipo}/{n}"
            errores += _revisar(donde, _errores_de_espiritu, donde, tipo, e, glosario, usadas, claves_de_nombre)
    return errores + _errores_de_sobrantes("espiritus/cualidades", glosario, usadas, "nadie la usa (bórrala del glosario)")


def _errores_de_numeros(numeros, glosario):
    errores = []
    if [n.get("numero") for n in numeros] != [1, 2, 3, 4, 5, 6, 7, 8, 9, 11, 22, 33]:
        errores.append("numerologia/numeros: tienen que ser 1 a 9, 11, 22 y 33, en ese orden")
    for n in numeros:
        errores += _errores_de_ficha(f"numerologia/numeros/{n.get('numero')}", n.get("rasgos", []), glosario, "rasgos", "el rasgo", "ningún glosario")
    return errores


def validar_numerologia(num, arb, esp):
    """Devuelve la lista de problemas de datos/numerologia.json (vacía si está bien)."""
    errores = _errores_de_estructura("numerologia", num, {"terminos": dict, "numeros": list})
    if errores:
        return errores
    return (_revisar("numerologia/terminos", _errores_de_terminos, "numerologia/terminos", num["terminos"], TERMINOS_DE_NUMEROLOGIA)
            + _revisar("numerologia/numeros", lambda: _errores_de_numeros(num["numeros"], {**esp["cualidades"], **arb["rasgos"]})))


def validar_anio_nuevo(fechas):
    """Problemas de datos/anio-nuevo-lunar.json: {año: "AAAA-MM-DD"} (lista vacía si está bien)."""
    errores = []
    try:
        anios = sorted(int(a) for a in fechas)
    except ValueError:
        return ["anio-nuevo-lunar: hay un año que no es un número"]
    if not anios:
        return ["anio-nuevo-lunar: no tiene ningún año"]
    if anios != list(range(anios[0], anios[-1] + 1)):
        errores.append("anio-nuevo-lunar: faltan años en el medio")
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
