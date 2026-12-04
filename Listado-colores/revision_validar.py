"""Validación de revisiones.csv y qué dice cada fila ante el dato de hoy. @deprecated desde el 2026-11-12 (la revisión por hablantes nativos no se mantiene; ver revision.py)."""
import datetime
import re
from md import celda, orden_idiomas, texto_valido
from revision_datos import ALCANCES, COLUMNAS, VEREDICTOS


def validar(filas, codigos, errores):
    vistos = set()
    for n, fila in enumerate(filas, start=2):
        idioma, alcance, elemento, veredicto, revisor, fecha, huella_revisada, nota = (fila[c] for c in COLUMNAS)
        donde = f"revisiones.csv línea {n}"
        if idioma not in codigos:
            errores.append(f"{donde}: idioma desconocido {idioma!r}")
        elif alcance not in ALCANCES:
            errores.append(f"{donde}: alcance desconocido {alcance!r} (debe ser {', '.join(ALCANCES)})")
        # Un elemento que ya no existe (se renombró o se quitó) no es un error: la revisión queda como «huérfana» en
        # revisiones.md. Romper la generación por eso obligaría a borrar un registro que sigue siendo historia.
        if veredicto not in VEREDICTOS:
            errores.append(f"{donde}: veredicto desconocido {veredicto!r} (debe ser {', '.join(VEREDICTOS)})")
        if not texto_valido(revisor, "\n", sin_espacios_sobrantes=True):
            errores.append(f"{donde}: revisor vacío, con espacios sobrantes o con saltos de línea")
        if not re.fullmatch(r"\d{4}-\d{2}-\d{2}", fecha):
            errores.append(f"{donde}: la fecha debe ser AAAA-MM-DD: {fecha!r}")
        else:
            try:
                datetime.date.fromisoformat(fecha)
            except ValueError:
                errores.append(f"{donde}: fecha que no existe: {fecha!r}")
        if not re.fullmatch(r"[0-9a-f]{8}", huella_revisada):
            errores.append(f"{donde}: la huella debe ser de 8 cifras hexadecimales en minúscula (la da el visor): {huella_revisada!r}")
        if nota != nota.strip() or (nota and not texto_valido(nota, "\n")):
            errores.append(f"{donde}: nota con espacios sobrantes o con saltos de línea")
        if veredicto in ("corregir", "dudoso") and not nota:
            errores.append(f"{donde}: un veredicto {veredicto!r} necesita una nota que diga qué corregir o de qué se duda")
        clave = (idioma, alcance, elemento, revisor)
        if clave in vistos:
            errores.append(f"{donde}: {revisor} ya revisó {alcance}/{elemento} en {idioma}: edita esa fila en vez de repetirla")
        vistos.add(clave)


def _lugar(universo_revisable, f):
    """Posición de un elemento en su lista; los que ya no existen van al final, por nombre."""
    lista = universo_revisable.get((f["idioma"], f["alcance"]), [])
    return (lista.index(f["elemento"]) if f["elemento"] in lista else len(lista), f["elemento"])


def situacion(filas, huellas_actuales):
    """Qué dice cada fila ante el dato de hoy: (atención, validados, con_dudas).

    `atención` es {tipo: [filas]}; `validados` y `con_dudas` son {(idioma, alcance): {elementos}}. Un elemento está validado si
    solo tiene filas `correcto` o `corregido` y tiene dudas si alguna fila es `corregir` o `dudoso`: una duda no es una revisión
    aprobada y no debe inflar la cobertura.

    - `caducada`: un `correcto` cuyo dato cambió después de la revisión; ya no cuenta como revisado.
    - `ya_cambio`: un `corregir` o `dudoso` cuyo dato cambió: quizá se corrigió, falta marcarlo `corregido`.
    - `sin_cambio`: un `corregido` cuyo dato sigue igual que cuando se revisó: la corrección no está aplicada.
    - `conflicto`: un elemento con un `correcto` vigente de una persona y un `corregir` o `dudoso` de otra.
    - `huerfana`: la fila habla de un elemento que ya no existe (se renombró o se quitó): no cuenta como revisado.
    """
    atencion = {"caducada": [], "ya_cambio": [], "sin_cambio": [], "conflicto": [], "huerfana": []}
    vigentes = {}
    for f in filas:
        actual = huellas_actuales.get((f["idioma"], f["alcance"]), {}).get(f["elemento"])
        if actual is None:
            atencion["huerfana"].append(f)
            continue
        igual = f["huella"] == actual
        if f["veredicto"] == "correcto" and not igual:
            atencion["caducada"].append(f)
            continue  # no cuenta: nadie ha visto el dato de hoy
        if f["veredicto"] in ("corregir", "dudoso") and not igual:
            atencion["ya_cambio"].append(f)
        if f["veredicto"] == "corregido" and igual:
            atencion["sin_cambio"].append(f)
        vigentes.setdefault((f["idioma"], f["alcance"], f["elemento"]), []).append(f)
    validados, con_dudas = {}, {}
    for (idioma, alcance, elemento), lista in vigentes.items():
        dudosas = [f for f in lista if f["veredicto"] in ("corregir", "dudoso")]
        if any(f["veredicto"] == "correcto" for f in lista) and any(f["huella"] == huellas_actuales[(idioma, alcance)][elemento] for f in dudosas):
            atencion["conflicto"].extend(lista)
        (con_dudas if dudosas else validados).setdefault((idioma, alcance), set()).add(elemento)
    return atencion, validados, con_dudas


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
