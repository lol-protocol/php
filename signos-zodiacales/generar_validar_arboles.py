"""Validación de los árboles."""
import datetime
import re
import zodiaco
from generar_constantes import TERMINOS_DE_ARBOLES
from generar_validar_base import _errores_de_ficha, _errores_de_glosario, _errores_de_terminos, _errores_de_traducciones, _fecha_valida


def _dias_del_anio(anio):
    inicio = datetime.date(anio, 1, 1)
    return [inicio + datetime.timedelta(days=n) for n in range((datetime.date(anio + 1, 1, 1) - inicio).days)]


def _errores_de_los_arboles(arb, esp):
    """Problemas del glosario de rasgos frente al de espiritus.json y de la lista de árboles (id y nombre científico)."""
    errores = []
    for clave in arb["rasgos"]:
        if clave in esp["cualidades"]:
            errores.append(f"arboles/rasgos/{clave}: ya está en el glosario de espiritus.json (úsalo desde ahí)")
    for clave, a in arb["arboles"].items():
        if not re.fullmatch(r"[a-z_]+", clave) or not str(a.get("cientifico", "")).strip():
            errores.append(f"arboles/arboles/{clave}: id (minúsculas) o nombre científico no válidos")
        errores += _errores_de_traducciones(f"arboles/arboles/{clave}/nombres", a.get("nombres", {}))
    return errores


def _errores_del_calendario_celta(arb, rasgos_validos, arboles_usados):
    """Problemas de los 13 meses celtas: sus árboles, sus fechas, que cubran el año sin huecos ni solapes y duren 28 días."""
    errores = []
    celta = arb["calendario_celta"]
    meses = celta.get("meses", [])
    if len(meses) != 13 or celta.get("dia_sin_arbol") != [12, 23]:
        errores.append("arboles/calendario_celta: tienen que ser 13 meses y el día sin árbol, el 23/12")
    cubiertos = {}
    for m in meses:
        donde = f"arboles/calendario_celta/{m.get('id')}"
        if m.get("arbol") not in arb["arboles"]:
            errores.append(f"{donde}: árbol desconocido {m.get('arbol')!r}")
        arboles_usados.add(m.get("arbol"))
        if not _fecha_valida(m.get("desde")) or not _fecha_valida(m.get("hasta")):
            errores.append(f"{donde}: desde o hasta no son fechas [mes, día] válidas")
            continue
        errores += rasgos_validos(donde, m.get("rasgos", []))
        dia = datetime.date(2025, *m["desde"])
        for _ in range(400):
            cubiertos.setdefault((dia.month, dia.day), []).append(m["id"])
            if [dia.month, dia.day] == m["hasta"]:
                break
            dia += datetime.timedelta(days=1)
        else:
            errores.append(f"{donde}: desde y hasta no se alcanzan")
    for dia in _dias_del_anio(2025):
        esperado = [] if [dia.month, dia.day] == [12, 23] else None
        veces = cubiertos.get((dia.month, dia.day), [])
        if (esperado == [] and veces) or (esperado is None and len(veces) != 1):
            errores.append(f"arboles/calendario_celta: el {dia.day:02d}/{dia.month:02d} cae en {len(veces)} meses")
            break
    if any(sum(1 for v in cubiertos.values() if m["id"] in v) != 28 for m in meses if "id" in m):
        errores.append("arboles/calendario_celta: cada mes dura 28 días en un año que no es bisiesto")
    return errores


def _errores_del_horoscopo(arb, rasgos_validos, arboles_usados):
    """Problemas de los 21 árboles del horóscopo: sus tramos tienen que cubrir cada día de un año bisiesto una sola vez."""
    errores = []
    horoscopo = arb["horoscopo"]
    if len(horoscopo) != 21 or len({h.get("arbol") for h in horoscopo}) != 21:
        errores.append("arboles/horoscopo: tienen que ser 21 árboles distintos")
    cobertura = {}
    for h in horoscopo:
        donde = f"arboles/horoscopo/{h.get('arbol')}"
        if h.get("arbol") not in arb["arboles"]:
            errores.append(f"{donde}: árbol desconocido")
        arboles_usados.add(h.get("arbol"))
        errores += rasgos_validos(donde, h.get("rasgos", []))
        for tramo in h.get("tramos", []):
            if len(tramo) != 2 or not all(_fecha_valida(p) for p in tramo):
                errores.append(f"{donde}: tramo no válido {tramo}")
                continue
            for dia in _dias_del_anio(2024):
                if zodiaco._en_rango((dia.month, dia.day), tramo[0], tramo[1]):
                    cobertura.setdefault((dia.month, dia.day), []).append(h["arbol"])
    for dia in _dias_del_anio(2024):
        veces = cobertura.get((dia.month, dia.day), [])
        if len(veces) != 1:
            errores.append(f"arboles/horoscopo: el {dia.day:02d}/{dia.month:02d} cae en {len(veces)} árboles")
            break
    return errores


def _errores_de_nakshatras(arb, rasgos_validos):
    """Problemas de las 27 mansiones lunares: numeración, nombres, árbol, nombre científico, `variable` y rasgos."""
    errores = []
    naks = arb["nakshatras"]
    if [n.get("numero") for n in naks] != list(range(1, 28)) or len({n.get("id") for n in naks}) != 27:
        errores.append("arboles/nakshatras: tienen que ser 27, numerados del 1 al 27 en orden, con ids distintos")
    for n in naks:
        donde = f"arboles/nakshatras/{n.get('numero')}"
        if not all(str(n.get(c, "")).strip() for c in ("nombre", "arbol", "cientifico")) or not isinstance(n.get("variable"), bool):
            errores.append(f"{donde}: nombre, arbol y cientifico no vacíos, y variable true o false")
        errores += rasgos_validos(donde, n.get("rasgos", []))
    return errores


def validar_arboles(arb, esp):
    """Devuelve la lista de problemas de datos/arboles.json (vacía si está bien); `esp` es espiritus.json."""
    if set(arb) != {"terminos", "rasgos", "arboles", "calendario_celta", "horoscopo", "nakshatras"}:
        return ["arboles: tiene que tener terminos, rasgos, arboles, calendario_celta, horoscopo y nakshatras, y nada más"]
    errores = (_errores_de_terminos("arboles/terminos", arb["terminos"], TERMINOS_DE_ARBOLES)
               + _errores_de_glosario("arboles/rasgos", arb["rasgos"])
               + _errores_de_los_arboles(arb, esp))

    usadas, arboles_usados = set(), set()
    glosario_de_rasgos = {**esp["cualidades"], **arb["rasgos"]}

    def rasgos_validos(donde, q):
        usadas.update(q)
        return _errores_de_ficha(donde, q, glosario_de_rasgos, "rasgos", "el rasgo", "ningún glosario")

    errores += _errores_del_calendario_celta(arb, rasgos_validos, arboles_usados)
    errores += _errores_del_horoscopo(arb, rasgos_validos, arboles_usados)
    for sobrante in sorted(set(arb["arboles"]) - arboles_usados):
        errores.append(f"arboles/arboles/{sobrante}: ningún sistema lo usa")
    errores += _errores_de_nakshatras(arb, rasgos_validos)
    for c in sorted(set(arb["rasgos"]) - usadas):
        errores.append(f"arboles/rasgos/{c}: nadie lo usa (bórralo del glosario)")
    return errores
