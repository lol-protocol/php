"""Validación de los 72 ángeles y los 72 demonios."""
import zodiaco
from generar_constantes import TERMINOS_DE_ESPIRITUS
from generar_exportar import publicos
from generar_validar_base import _errores_de_campos, _errores_de_estructura, _errores_de_ids, _errores_de_numeracion, _revisar_en
from generar_validar_textos import _errores_de_ficha, _errores_de_glosario, _errores_de_sobrantes, _errores_de_terminos

_CAMPOS_COMUNES = ("numero", "id", "nombre", "cualidades")
_CAMPOS = {"angeles": _CAMPOS_COMUNES, "demonios": (*_CAMPOS_COMUNES, "rangos", "legiones")}


def _errores_de_demonio(donde, e):
    """Problemas de lo que solo lleva un demonio: los rangos y las legiones."""
    errores = []
    rangos, legiones = e.get("rangos"), e.get("legiones")
    if not rangos or not set(rangos) <= set(zodiaco.RANGOS) or len(set(rangos)) != len(rangos):
        errores.append(f"{donde}: rangos tiene que ser una lista sin repetir de {zodiaco.RANGOS}")
    if legiones is not None and (not zodiaco._es_entero(legiones) or legiones < 1):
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


def _errores_de_espiritu(donde, lista, e, glosario, usadas, claves_de_nombre):
    """Problemas de un ángel o un demonio."""
    errores = _errores_de_campos(donde, e, _CAMPOS[lista], ("alias",))
    if not str(e.get("nombre", "")).strip():
        errores.append(f"{donde}: nombre vacío")
    cualidades = e.get("cualidades", [])
    usadas.update(cualidades)
    errores += _errores_de_ficha(donde, cualidades, glosario, "cualidades", "la cualidad", "el glosario")
    if lista == "demonios":
        errores += _errores_de_demonio(donde, e)
    return errores + _errores_de_nombres(donde, e, (lista, e.get("numero")), claves_de_nombre)


def _errores_de_lista(donde, entradas):
    """Problemas de una de las dos listas: los 72 en orden, con ids válidos y sin repetir."""
    return _errores_de_numeracion(donde, entradas, 72) + _errores_de_ids(donde, entradas, r"[a-z]+(-[a-z]+)?")


def validar_espiritus(esp, usadas_fuera=()):
    """Devuelve la lista de problemas de datos/espiritus.json (vacía si está bien).

    `usadas_fuera` son las claves que usan los demás archivos: una cualidad que solo usa un árbol o un número no sobra.
    """
    errores = _errores_de_estructura("espiritus", esp, {"terminos": dict, "cualidades": dict, "angeles": list, "demonios": list})
    if errores:
        return errores
    glosario = esp["cualidades"]
    errores = (_revisar_en("espiritus/terminos", _errores_de_terminos, esp["terminos"], TERMINOS_DE_ESPIRITUS)
               + _revisar_en("espiritus/cualidades", _errores_de_glosario, glosario))
    usadas, claves_de_nombre = set(usadas_fuera), {}
    for lista in zodiaco._LISTAS.values():
        errores += _revisar_en(f"espiritus/{lista}", _errores_de_lista, esp[lista])
        for n, e in enumerate(esp[lista], 1):
            errores += _revisar_en(f"espiritus/{lista}/{n}", _errores_de_espiritu, lista, e, glosario, usadas, claves_de_nombre)
    return errores + _errores_de_sobrantes("espiritus/cualidades", glosario, usadas, "nadie la usa (bórrala del glosario)")


__all__ = publicos(globals())
