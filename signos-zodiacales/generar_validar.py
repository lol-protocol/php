"""Validación general y de las figuras."""
import re
import zodiaco
from generar_constantes import ELEMENTOS_CHINOS, ELEMENTOS_OCCIDENTALES, ESTADOS_DE_REVISION, IDIOMAS, MODALIDADES, POLARIDADES, TERMINOS_DE_INTERFAZ
from generar_exportar import publicos
from generar_validar_base import (
    _errores_de_campos, _errores_de_cobertura, _errores_de_terminos, _errores_de_traducciones, _fecha_iso_valida, _fecha_valida, _revisar,
)

_CODIGOS = set(IDIOMAS)


_TERMINOS = ELEMENTOS_OCCIDENTALES | ELEMENTOS_CHINOS | MODALIDADES | POLARIDADES | TERMINOS_DE_INTERFAZ | set(zodiaco.ORDEN_CALDEO)


_CAMPOS = ("version", "revision", "terminos", "nombres_del_ciclo", "troncos", "signos")
_CAMPOS_DE_SIGNO = ("id", "tipo", "nombres", "descripciones", "descripciones_largas", "elemento", "constelacion", "figura")
_CAMPOS_POR_TIPO = {"occidental": ("simbolo", "modalidad", *zodiaco.SISTEMAS), "chino": ("rama", "polaridad")}

# Un trazo («d» de un <path>): empieza en M y solo lleva órdenes, números y separadores, así que no puede cerrar el atributo.
_TRAZO = r"M[MLHVCSQTAZmlhvcsqtaz0-9 .,-]+"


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
            errores += _errores_de_campos(f"revision/{codigo}", estado, ("estado", "por", "fecha"))
            if not str(estado.get("por", "")).strip() or not _fecha_iso_valida(estado.get("fecha")):
                errores.append(f"revision/{codigo}: un idioma revisado necesita «por» (quién) y «fecha» (AAAA-MM-DD)")
        elif set(estado) != {"estado"}:
            errores.append(f"revision/{codigo}: sin_revisar no lleva más campos")
    return errores


def _errores_del_ciclo(datos):
    """Problemas de las reglas de `nombres_del_ciclo`."""
    errores = []
    ciclo = datos.get("nombres_del_ciclo", {})
    if set(ciclo) != _CODIGOS:
        errores.append(f"nombres_del_ciclo: no tiene exactamente los {len(IDIOMAS)} idiomas")
    for codigo, regla in ciclo.items():
        errores += _errores_de_campos(f"nombres_del_ciclo/{codigo}", regla, ("plantilla", "idiomatica"), ("elision", "elementos"))
        plantilla = regla.get("plantilla", "")
        if "{elemento}" not in plantilla or not ("{animal}" in plantilla or "{animal_minusculas}" in plantilla):
            errores.append(f"nombres_del_ciclo/{codigo}: la plantilla necesita {{elemento}} y {{animal}}")
        if not isinstance(regla.get("idiomatica"), bool):
            errores.append(f"nombres_del_ciclo/{codigo}: idiomatica tiene que ser true o false")
        elementos = regla.get("elementos", {})
        if not set(elementos) <= ELEMENTOS_CHINOS or not all(isinstance(t, str) and t.strip() for t in elementos.values()):
            errores.append(f"nombres_del_ciclo/{codigo}: elementos solo puede cambiar elementos chinos, por un texto no vacío")
    return errores


def _errores_de_troncos(datos):
    """Problemas de los 10 troncos celestes."""
    errores = []
    troncos = datos.get("troncos", [])
    if len(troncos) != 10:
        errores.append("troncos: tienen que ser los 10 troncos celestes")
        return errores
    for i, t in enumerate(troncos):
        errores += _errores_de_campos(f"troncos/{i}", t, ("hanzi", "pinyin", "elemento", "polaridad"))
        if t.get("elemento") not in ELEMENTOS_CHINOS or not t.get("hanzi") or not t.get("pinyin"):
            errores.append(f"troncos/{i}: falta hanzi o pinyin, o el elemento no es válido")
        if t.get("polaridad") != ("yang" if i % 2 == 0 else "yin"):
            errores.append(f"troncos/{i}: la polaridad tiene que alternar yang y yin")
        if i % 2 == 1 and t.get("elemento") != troncos[i - 1].get("elemento"):
            errores.append(f"troncos/{i}: cada elemento ocupa dos troncos seguidos")
    return errores


def _errores_de_occidental(sid, s):
    """Problemas de lo que solo lleva un signo occidental: elemento, modalidad, símbolo y fechas."""
    errores = []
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
    return errores


def _errores_de_chino(sid, s):
    """Problemas de lo que solo lleva un animal chino: elemento, polaridad y rama terrestre."""
    errores = []
    if s.get("elemento") not in ELEMENTOS_CHINOS:
        errores.append(f"{sid}: elemento chino no válido")
    if s.get("polaridad") not in POLARIDADES:
        errores.append(f"{sid}: polaridad no válida")
    rama = s.get("rama", {})
    if not isinstance(rama, dict) or len(rama.get("hanzi", "")) != 1 or not rama.get("pinyin"):
        errores.append(f"{sid}: rama necesita hanzi (un carácter) y pinyin")
    return errores


_ERRORES_POR_TIPO = {"occidental": _errores_de_occidental, "chino": _errores_de_chino}


def _errores_de_signo(s):
    """Problemas de un signo: sus textos, su tipo (occidental o chino), su figura y sus variantes."""
    errores = []
    sid = s["id"]
    if not isinstance(sid, str) or not re.fullmatch(r"[a-z]+", sid):
        return [f"signos: id no válido {sid!r} (son minúsculas)"]
    for campo in ("nombres", "descripciones", "descripciones_largas"):
        errores += _errores_de_traducciones(f"{sid}/{campo}", s.get(campo, {}))
    if s["tipo"] in _ERRORES_POR_TIPO:
        errores += _errores_de_campos(sid, s, _CAMPOS_DE_SIGNO + _CAMPOS_POR_TIPO[s["tipo"]], ("variantes",))
        errores += _ERRORES_POR_TIPO[s["tipo"]](sid, s)
    else:
        errores.append(f"{sid}: tipo desconocido {s['tipo']!r}")
    if "constelacion" in s:
        errores += _errores_de_figura(sid, s)
    for codigo, variante in s.get("variantes", {}).items():
        if codigo not in IDIOMAS:
            errores.append(f"{sid}: variante para un idioma desconocido: {codigo!r}")
        errores += _errores_de_campos(f"{sid}/variantes/{codigo}", variante, ("constelacion", "figura"))
        errores += _errores_de_figura(f"{sid}/variantes/{codigo}", variante)
    return errores


def _errores_del_conjunto(signos):
    """Problemas de los signos entre sí: ids, cuántos hay de cada tipo y que los occidentales cubran el año sin huecos ni solapes."""
    errores = []
    if len({s["id"] for s in signos}) != len(signos):
        errores.append("hay ids de signo repetidos")
    for tipo in _ERRORES_POR_TIPO:
        cuantos = sum(s["tipo"] == tipo for s in signos)
        if cuantos != 12:
            errores.append(f"signos: tienen que ser 12 de tipo {tipo}, no {cuantos}")
    for sistema in zodiaco.SISTEMAS:
        rangos = [(s[sistema]["desde"], s[sistema]["hasta"]) for s in signos if s["tipo"] == "occidental"]
        errores += _errores_de_cobertura(f"signos/{sistema}", rangos, "signos")
    return errores


def validar(datos):
    """Devuelve la lista de problemas de datos/signos.json (vacía si está bien)."""
    if not isinstance(datos, dict) or not isinstance(datos.get("signos"), list):
        return ["signos: el archivo tiene que ser un objeto con la lista «signos»"]
    errores = (_errores_de_campos("signos.json", datos, _CAMPOS) + _revisar("version o revision", _errores_de_version_y_revision, datos)
               + _revisar("terminos", lambda: _errores_de_terminos("terminos", datos["terminos"], _TERMINOS))
               + _revisar("nombres_del_ciclo", _errores_del_ciclo, datos)
               + _revisar("troncos", _errores_de_troncos, datos))
    for n, s in enumerate(datos["signos"], 1):
        errores += _revisar(f"signos/{n}", _errores_de_signo, s)
    # El conjunto solo se mira si cada signo está bien por separado: con una fecha rota, el hueco sería un aviso de más.
    return errores or _errores_del_conjunto(datos["signos"])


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
