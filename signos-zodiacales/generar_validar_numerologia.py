"""Validación de la numerología."""
import zodiaco
from generar_constantes import TERMINOS_DE_NUMEROLOGIA
from generar_exportar import publicos
from generar_validar_base import _errores_de_campos, _errores_de_estructura, _revisar, _revisar_en
from generar_validar_textos import _errores_de_ficha, _errores_de_terminos

_NUMEROS = [*range(1, 10), *zodiaco.NUMEROS_MAESTROS]


def _errores_de_numeros(numeros, glosario):
    errores = []
    if [n.get("numero") for n in numeros] != _NUMEROS:
        errores.append("numerologia/numeros: tienen que ser 1 a 9, 11, 22 y 33, en ese orden")
    for n in numeros:
        donde = f"numerologia/numeros/{n.get('numero')}"
        errores += _errores_de_campos(donde, n, ("numero", "rasgos"))
        errores += _errores_de_ficha(donde, n.get("rasgos", []), glosario, "rasgos", "el rasgo", "ningún glosario")
    return errores


def validar_numerologia(num, arb, esp):
    """Devuelve la lista de problemas de datos/numerologia.json (vacía si está bien)."""
    errores = _errores_de_estructura("numerologia", num, {"terminos": dict, "numeros": list})
    if errores:
        return errores
    return (_revisar_en("numerologia/terminos", _errores_de_terminos, num["terminos"], TERMINOS_DE_NUMEROLOGIA)
            + _revisar("numerologia/numeros", lambda: _errores_de_numeros(num["numeros"], {**esp["cualidades"], **arb["rasgos"]})))


__all__ = publicos(globals())
