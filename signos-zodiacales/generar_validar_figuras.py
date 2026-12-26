"""Validación de las constelaciones y las figuras."""
import re
import zodiaco
from generar_exportar import publicos

# Un trazo («d» de un <path>): empieza en M y solo lleva órdenes, números y separadores, así que no puede cerrar el atributo.
_TRAZO = r"M[MLHVCSQTAZmlhvcsqtaz0-9 .,-]+"


def _errores_de_figura(donde, s):
    """Problemas de la constelación y la figura de un signo o de una variante."""
    errores = []
    if "constelacion" not in s:
        return [f"{donde}: falta la constelación"]
    estrellas = s["constelacion"]["estrellas"]
    for a, b in s["constelacion"]["lineas"]:
        if not all(zodiaco._es_entero(n) and 0 <= n < len(estrellas) for n in (a, b)):
            errores.append(f"{donde}: una línea apunta a una estrella que no existe")
        elif a == b:
            errores.append(f"{donde}: una línea une la estrella {a} consigo misma")
    for x, y in estrellas:
        if not (0 <= x <= 200 and 0 <= y <= 200):
            errores.append(f"{donde}: una estrella cae fuera del cuadro de 200×200")
    if not s.get("figura") or not all(re.fullmatch(_TRAZO, d) for d in s["figura"]):
        errores.append(f"{donde}: falta la figura (lista de trazos SVG) o tiene un trazo vacío o no válido")
    return errores


__all__ = publicos(globals())
