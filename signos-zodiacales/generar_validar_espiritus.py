"""Validación de espíritus, numerología y año nuevo."""
import datetime
import re
import zodiaco
from generar_constantes import TERMINOS_DE_ESPIRITUS, TERMINOS_DE_NUMEROLOGIA
from generar_fichas_base import anios
from generar_validar_base import _errores_de_ficha, _errores_de_glosario, _errores_de_terminos


def validar_espiritus(esp):
    """Devuelve la lista de problemas de datos/espiritus.json (vacía si está bien)."""
    if set(esp) != {"terminos", "cualidades", "angeles", "demonios"}:
        return ["espiritus: tiene que tener terminos, cualidades, angeles y demonios, y nada más"]
    errores = (_errores_de_terminos("espiritus/terminos", esp["terminos"], TERMINOS_DE_ESPIRITUS)
               + _errores_de_glosario("espiritus/cualidades", esp["cualidades"]))

    usadas = set()
    claves_de_nombre = {}  # nombre o alias normalizado -> (tipo, número): ninguno puede ser de dos
    for tipo, lista in (("angeles", esp["angeles"]), ("demonios", esp["demonios"])):
        if [e.get("numero") for e in lista] != list(range(1, 73)):
            errores.append(f"espiritus/{tipo}: tienen que ser 72, numerados del 1 al 72 en orden")
        ids = [e.get("id") for e in lista]
        if len(set(ids)) != len(ids):
            errores.append(f"espiritus/{tipo}: ids repetidos")
        for e in lista:
            donde = f"espiritus/{tipo}/{e.get('numero')}"
            if not re.fullmatch(r"[a-z]+(-[a-z]+)?", str(e.get("id", ""))) or not str(e.get("nombre", "")).strip():
                errores.append(f"{donde}: id (minúsculas) o nombre no válidos")
            q = e.get("cualidades", [])
            usadas |= set(q)
            errores += _errores_de_ficha(donde, q, esp["cualidades"], "cualidades", "la cualidad", "el glosario")
            if tipo == "demonios":
                if not e.get("rangos") or not set(e["rangos"]) <= set(zodiaco.RANGOS) or len(set(e["rangos"])) != len(e["rangos"]):
                    errores.append(f"{donde}: rangos tiene que ser una lista sin repetir de {zodiaco.RANGOS}")
                legiones = e.get("legiones")
                if legiones is not None and (isinstance(legiones, bool) or not isinstance(legiones, int) or legiones < 1):
                    errores.append(f"{donde}: legiones es un entero positivo o null")
            elif not set(e) <= {"numero", "id", "nombre", "alias", "cualidades"} or "cualidades" not in e:
                errores.append(f"{donde}: un ángel solo lleva numero, id, nombre, alias (opcional) y cualidades")
            alias = e.get("alias", [])
            if not isinstance(alias, list) or not all(isinstance(x, str) and zodiaco.clave_de_nombre(x) for x in alias):
                errores.append(f"{donde}: alias es una lista de nombres")
            else:
                for nombre in [e.get("nombre", ""), *alias]:
                    clave = zodiaco.clave_de_nombre(str(nombre))
                    if clave in claves_de_nombre and claves_de_nombre[clave] != (tipo, e.get("numero")):
                        errores.append(f"{donde}: el nombre {nombre!r} ya es de {claves_de_nombre[clave]}")
                    claves_de_nombre.setdefault(clave, (tipo, e.get("numero")))
    for c in sorted(set(esp["cualidades"]) - usadas):
        errores.append(f"espiritus/cualidades/{c}: nadie la usa (bórrala del glosario)")
    return errores


def validar_numerologia(num, arb, esp):
    """Devuelve la lista de problemas de datos/numerologia.json (vacía si está bien)."""
    if set(num) != {"terminos", "numeros"}:
        return ["numerologia: tiene que tener terminos y numeros, y nada más"]
    errores = _errores_de_terminos("numerologia/terminos", num["terminos"], TERMINOS_DE_NUMEROLOGIA)
    if [n.get("numero") for n in num["numeros"]] != [1, 2, 3, 4, 5, 6, 7, 8, 9, 11, 22, 33]:
        errores.append("numerologia/numeros: tienen que ser 1 a 9, 11, 22 y 33, en ese orden")
    for n in num["numeros"]:
        q = n.get("rasgos", [])
        if not 1 <= len(q) <= 5 or len(set(q)) != len(q):
            errores.append(f"numerologia/numeros/{n.get('numero')}: de 1 a 5 rasgos, sin repetir")
        for c in q:
            if c not in arb["rasgos"] and c not in esp["cualidades"]:
                errores.append(f"numerologia/numeros/{n.get('numero')}: el rasgo {c!r} no está en ningún glosario")
    return errores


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
        try:
            dia = datetime.date.fromisoformat(fechas[str(anio)])
        except (TypeError, ValueError):
            errores.append(f"anio-nuevo-lunar/{anio}: la fecha no es AAAA-MM-DD")
            continue
        if not (dia.year == anio and datetime.date(anio, 1, 21) <= dia <= datetime.date(anio, 2, 20)):
            errores.append(f"anio-nuevo-lunar/{anio}: {dia} no cae entre el 21/01 y el 20/02 de su año")
        if anterior and not 353 <= (dia - anterior).days <= 385:
            errores.append(f"anio-nuevo-lunar/{anio}: un año lunar dura entre 353 y 385 días")
        anterior = dia
    return errores


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
