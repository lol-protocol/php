"""Validación general y de las figuras."""
import re
import zodiaco
from generar_constantes import ELEMENTOS_CHINOS, ELEMENTOS_OCCIDENTALES, ESTADOS_DE_REVISION, IDIOMAS, MODALIDADES, POLARIDADES, TERMINOS_DE_INTERFAZ
from generar_validar_base import _errores_de_traducciones, _fecha_iso_valida, _fecha_valida


_CODIGOS = set(IDIOMAS)


def _errores_de_version_y_revision(datos):
    """Problemas de `version` y de `revision` (el estado de revisión de cada idioma)."""
    errores = []
    if not re.fullmatch(r"\d+\.\d+\.\d+", str(datos.get("version", ""))):
        errores.append("version: tiene que ser X.Y.Z (versionado semántico)")

    revision = datos.get("revision", {})
    if set(revision) != _CODIGOS:
        errores.append(f"revision: no tiene exactamente los {len(IDIOMAS)} idiomas")
    for codigo, estado in revision.items():
        if estado.get("estado") not in ESTADOS_DE_REVISION:
            errores.append(f"revision/{codigo}: estado tiene que ser uno de {ESTADOS_DE_REVISION}")
        elif estado["estado"] == "revisado":
            if not str(estado.get("por", "")).strip() or not _fecha_iso_valida(estado.get("fecha")):
                errores.append(f"revision/{codigo}: un idioma revisado necesita «por» (quién) y «fecha» (AAAA-MM-DD)")
        elif set(estado) != {"estado"}:
            errores.append(f"revision/{codigo}: sin_revisar no lleva más campos")
    return errores


def _errores_de_terminos_y_ciclo(datos):
    """Problemas de los términos traducidos y de las reglas de `nombres_del_ciclo`."""
    errores = []
    terminos = datos.get("terminos", {})
    necesarios = (ELEMENTOS_OCCIDENTALES | ELEMENTOS_CHINOS | MODALIDADES | POLARIDADES
                  | TERMINOS_DE_INTERFAZ | set(zodiaco.ORDEN_CALDEO))
    for t in sorted(necesarios):
        errores += _errores_de_traducciones(f"terminos/{t}", terminos.get(t, {}))

    ciclo = datos.get("nombres_del_ciclo", {})
    if set(ciclo) != _CODIGOS:
        errores.append(f"nombres_del_ciclo: no tiene exactamente los {len(IDIOMAS)} idiomas")
    for codigo, regla in ciclo.items():
        plantilla = regla.get("plantilla", "")
        if "{elemento}" not in plantilla or not ("{animal}" in plantilla or "{animal_minusculas}" in plantilla):
            errores.append(f"nombres_del_ciclo/{codigo}: la plantilla necesita {{elemento}} y {{animal}}")
        if not isinstance(regla.get("idiomatica"), bool):
            errores.append(f"nombres_del_ciclo/{codigo}: idiomatica tiene que ser true o false")
        if not set(regla.get("elementos", {})) <= ELEMENTOS_CHINOS:
            errores.append(f"nombres_del_ciclo/{codigo}: elementos solo puede cambiar elementos chinos")
    return errores


def _errores_de_troncos(datos):
    """Problemas de los 10 troncos celestes."""
    errores = []
    troncos = datos.get("troncos", [])
    if len(troncos) != 10:
        errores.append("troncos: tienen que ser los 10 troncos celestes")
        return errores
    for i, t in enumerate(troncos):
        if t.get("elemento") not in ELEMENTOS_CHINOS or not t.get("hanzi") or not t.get("pinyin"):
            errores.append(f"troncos/{i}: falta hanzi o pinyin, o el elemento no es válido")
        if t.get("polaridad") != ("yang" if i % 2 == 0 else "yin"):
            errores.append(f"troncos/{i}: la polaridad tiene que alternar yang y yin")
        if i % 2 == 1 and t.get("elemento") != troncos[i - 1].get("elemento"):
            errores.append(f"troncos/{i}: cada elemento ocupa dos troncos seguidos")
    return errores


def _errores_de_signo(s):
    """Problemas de un signo: sus textos, su tipo (occidental o chino), su figura y sus variantes."""
    errores = []
    sid = s["id"]
    for campo in ("nombres", "descripciones", "descripciones_largas"):
        if set(s.get(campo, {})) != _CODIGOS:
            errores.append(f"{sid}: {campo} no tiene exactamente los {len(IDIOMAS)} idiomas")
        elif any(not texto.strip() for texto in s[campo].values()):
            errores.append(f"{sid}: {campo} tiene un texto vacío")
    if s["tipo"] == "occidental":
        if s.get("elemento") not in ELEMENTOS_OCCIDENTALES:
            errores.append(f"{sid}: elemento occidental no válido")
        if s.get("modalidad") not in MODALIDADES:
            errores.append(f"{sid}: modalidad no válida")
        if len(s.get("simbolo", "")) != 1:
            errores.append(f"{sid}: simbolo tiene que ser un solo carácter")
        for sistema in zodiaco.SISTEMAS:
            rango = s.get(sistema, {})
            if not (_fecha_valida(rango.get("desde")) and _fecha_valida(rango.get("hasta"))):
                errores.append(f"{sid}: {sistema} necesita desde y hasta como [mes, día] válidos")
    elif s["tipo"] == "chino":
        if s.get("elemento") not in ELEMENTOS_CHINOS:
            errores.append(f"{sid}: elemento chino no válido")
        if s.get("polaridad") not in POLARIDADES:
            errores.append(f"{sid}: polaridad no válida")
        rama = s.get("rama", {})
        if not isinstance(rama, dict) or len(rama.get("hanzi", "")) != 1 or not rama.get("pinyin"):
            errores.append(f"{sid}: rama necesita hanzi (un carácter) y pinyin")
    else:
        errores.append(f"{sid}: tipo desconocido {s['tipo']!r}")
    if "constelacion" in s:
        errores += _errores_de_figura(sid, s)
    for codigo, variante in s.get("variantes", {}).items():
        if codigo not in IDIOMAS:
            errores.append(f"{sid}: variante para un idioma desconocido: {codigo!r}")
        errores += _errores_de_figura(f"{sid}/variantes/{codigo}", variante)
    return errores


def validar(datos):
    """Devuelve la lista de problemas de datos/signos.json (vacía si está bien)."""
    errores = _errores_de_version_y_revision(datos) + _errores_de_terminos_y_ciclo(datos) + _errores_de_troncos(datos)
    ids = [s["id"] for s in datos["signos"]]
    if len(ids) != len(set(ids)):
        errores.append("hay ids de signo repetidos")
    for s in datos["signos"]:
        errores += _errores_de_signo(s)
    return errores


def _errores_de_figura(donde, s):
    """Problemas de la constelación y la figura de un signo o de una variante."""
    errores = []
    if "constelacion" not in s:
        return [f"{donde}: falta la constelación"]
    estrellas = s["constelacion"]["estrellas"]
    for a, b in s["constelacion"]["lineas"]:
        if not (0 <= a < len(estrellas) and 0 <= b < len(estrellas)):
            errores.append(f"{donde}: una línea apunta a una estrella que no existe")
    for x, y in estrellas:
        if not (0 <= x <= 200 and 0 <= y <= 200):
            errores.append(f"{donde}: una estrella cae fuera del cuadro de 200×200")
    if not s.get("figura") or any(not d.strip() for d in s["figura"]):
        errores.append(f"{donde}: falta la figura (lista de trazos) o tiene un trazo vacío")
    return errores


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
