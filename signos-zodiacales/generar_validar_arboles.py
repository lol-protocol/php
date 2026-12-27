"""Validación de los árboles."""
import re
import zodiaco
from generar_constantes import TERMINOS_DE_ARBOLES
from generar_exportar import publicos
from generar_validar_base import (
    _errores_de_campos, _errores_de_cobertura, _errores_de_estructura, _errores_de_ids, _errores_de_numeracion,
    _errores_de_orden, _fecha_valida, _revisar, _revisar_en,
)
from generar_validar_textos import (
    _errores_de_ficha, _errores_de_glosario, _errores_de_sobrantes, _errores_de_terminos, _errores_de_traducciones,
)

_ESTRUCTURA = {"terminos": dict, "rasgos": dict, "arboles": dict, "calendario_celta": dict, "horoscopo": list, "nakshatras": list}
_DIA_SIN_ARBOL = (12, 23)
_CAMPOS_DE_MES = ("id", "arbol", "ogham", "desde", "hasta", "rasgos")
_CAMPOS_DE_NAKSHATRA = ("numero", "id", "nombre", "arbol", "cientifico", "variable", "rasgos")


def _errores_de_nombres_repetidos(arboles):
    """Dos árboles distintos con el mismo nombre en un idioma: quien lee no sabe de cuál se habla."""
    errores, vistos = [], {}
    for clave, a in arboles.items():
        for codigo, nombre in a.get("nombres", {}).items():
            otro = vistos.setdefault((codigo, str(nombre).strip().lower()), clave)
            if otro != clave:
                errores.append(f"arboles/arboles: {otro!r} y {clave!r} se dicen igual en {codigo}")
    return errores


def _errores_de_los_arboles(arb, esp):
    """Problemas del glosario de rasgos frente al de espiritus.json y de la lista de árboles (id, nombre científico y nombres repetidos)."""
    errores = []
    for clave in arb["rasgos"]:
        if clave in esp["cualidades"]:
            errores.append(f"arboles/rasgos/{clave}: ya está en el glosario de espiritus.json (úsalo desde ahí)")
    for clave, a in arb["arboles"].items():
        errores += _errores_de_campos(f"arboles/arboles/{clave}", a, ("cientifico", "nombres"))
        if not re.fullmatch(r"[a-z_]+", clave) or not str(a.get("cientifico", "")).strip():
            errores.append(f"arboles/arboles/{clave}: id (minúsculas) o nombre científico no válidos")
        errores += _errores_de_traducciones(f"arboles/arboles/{clave}/nombres", a.get("nombres", {}))
    return errores + _errores_de_nombres_repetidos(arb["arboles"])


def _errores_del_calendario_celta(arb, errores_de_entrada):
    """Problemas de los 13 meses celtas: sus árboles, sus fechas, que cubran el año sin huecos ni solapes y duren 28 días."""
    rangos = []
    celta = arb["calendario_celta"]
    meses = celta.get("meses", [])
    errores = (_errores_de_campos("arboles/calendario_celta", celta, ("meses", "dia_sin_arbol"))
               + _errores_de_ids("arboles/calendario_celta", meses))
    if len(meses) != 13 or celta.get("dia_sin_arbol") != list(_DIA_SIN_ARBOL):
        errores.append("arboles/calendario_celta: tienen que ser 13 meses y el día sin árbol, el 23/12")
    for m in meses:
        donde = f"arboles/calendario_celta/{m.get('id')}"
        errores += _errores_de_campos(donde, m, _CAMPOS_DE_MES) + errores_de_entrada(donde, m)
        if not str(m.get("ogham", "")).strip():
            errores.append(f"{donde}: ogham vacío")
        desde, hasta = m.get("desde"), m.get("hasta")
        if not _fecha_valida(desde) or not _fecha_valida(hasta):
            errores.append(f"{donde}: desde o hasta no son fechas [mes, día] válidas")
            continue
        rangos.append((desde, hasta))
        if (zodiaco._dia_del_anio(hasta) - zodiaco._dia_del_anio(desde)) % 365 + 1 != 28:
            errores.append(f"{donde}: cada mes dura 28 días en un año que no es bisiesto")
    donde = "arboles/calendario_celta"
    return errores + (_errores_de_cobertura(donde, rangos, "meses", sin_cubrir=(_DIA_SIN_ARBOL,)) or _errores_de_orden(donde, rangos))


def _errores_del_horoscopo(arb, errores_de_entrada):
    """Problemas de los 21 árboles del horóscopo: sus tramos tienen que cubrir cada día del año una sola vez."""
    errores, rangos = [], []
    horoscopo = arb["horoscopo"]
    if len(horoscopo) != 21 or len({h.get("arbol") for h in horoscopo}) != 21:
        errores.append("arboles/horoscopo: tienen que ser 21 árboles distintos")
    for h in horoscopo:
        donde = f"arboles/horoscopo/{h.get('arbol')}"
        errores += _errores_de_campos(donde, h, ("arbol", "tramos", "rasgos")) + errores_de_entrada(donde, h)
        for tramo in h.get("tramos", []):
            if len(tramo) != 2 or not all(_fecha_valida(p) for p in tramo):
                errores.append(f"{donde}: tramo no válido {tramo}")
            else:
                rangos.append(tramo)
    return errores + _errores_de_cobertura("arboles/horoscopo", rangos, "árboles")


def _errores_de_nakshatras(arb, errores_de_rasgos):
    """Problemas de las 27 mansiones lunares: numeración, nombres, árbol, nombre científico, `variable` y rasgos."""
    naks = arb["nakshatras"]
    errores = _errores_de_ids("arboles/nakshatras", naks) + _errores_de_numeracion("arboles/nakshatras", naks, 27)
    for n in naks:
        donde = f"arboles/nakshatras/{n.get('numero')}"
        errores += _errores_de_campos(donde, n, _CAMPOS_DE_NAKSHATRA)
        if not all(str(n.get(c, "")).strip() for c in ("nombre", "arbol", "cientifico")) or not isinstance(n.get("variable"), bool):
            errores.append(f"{donde}: nombre, arbol y cientifico no vacíos, y variable true o false")
        errores += errores_de_rasgos(donde, n)
    return errores


def validar_arboles(arb, esp, usados_fuera=()):
    """Devuelve la lista de problemas de datos/arboles.json (vacía si está bien); `esp` es espiritus.json.

    `usados_fuera` son las claves que usan los demás archivos: un rasgo que solo usa un número no sobra.
    """
    errores = _errores_de_estructura("arboles", arb, _ESTRUCTURA)
    if errores:
        return errores
    usados, arboles_usados = set(usados_fuera), set()
    glosario = {**esp["cualidades"], **arb["rasgos"]}

    def errores_de_rasgos(donde, entrada):
        rasgos = entrada.get("rasgos", [])
        usados.update(rasgos)
        return _errores_de_ficha(donde, rasgos, glosario, "rasgos", "el rasgo", "ningún glosario")

    def errores_de_entrada(donde, entrada):
        arbol = entrada.get("arbol")
        arboles_usados.add(arbol)
        desconocido = [] if arbol in arb["arboles"] else [f"{donde}: árbol desconocido {arbol!r}"]
        return desconocido + errores_de_rasgos(donde, entrada)

    return (_revisar_en("arboles/terminos", _errores_de_terminos, arb["terminos"], TERMINOS_DE_ARBOLES)
            + _revisar_en("arboles/rasgos", _errores_de_glosario, arb["rasgos"])
            + _revisar("arboles/arboles", _errores_de_los_arboles, arb, esp)
            + _revisar("arboles/calendario_celta", _errores_del_calendario_celta, arb, errores_de_entrada)
            + _revisar("arboles/horoscopo", _errores_del_horoscopo, arb, errores_de_entrada)
            + _revisar("arboles/nakshatras", _errores_de_nakshatras, arb, errores_de_rasgos)
            + _errores_de_sobrantes("arboles/arboles", arb["arboles"], arboles_usados, "ningún sistema lo usa")
            + _errores_de_sobrantes("arboles/rasgos", arb["rasgos"], usados, "nadie lo usa (bórralo del glosario)"))


__all__ = publicos(globals())
