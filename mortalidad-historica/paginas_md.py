"""Las páginas Markdown: la de cada idioma, su índice y la tabla de epidemias."""
from collections import Counter
from comun import ENCABEZADO_GENERADO, CAUSAS_DELICADAS, IDIOMAS
from textos import cie10_compacto


def _tabla_de_causas(grupo, modernas):
    """Las líneas Markdown de una tabla de términos históricos; `modernas` es {id: fila de causas_modernas}."""
    salida = ["| Término | Causa moderna | CIE-10 | Confianza | Nota | Estado |", "|---|---|---|---|---|---|"]
    for f in grupo:
        m = modernas[f["causa_id"]]
        rango = ""
        if f["desde"] or f["hasta"]:
            rango = f" ({f['desde'] or '…'}–{f['hasta'] or '…'})"
        nota = (f["nota"] + rango).strip()
        salida.append(f"| {f['termino']} | {m['nombre_spa']} | {cie10_compacto(m['cie10'].split(';'))} | "
                      f"{f['confianza']} | {nota} | {f['estado']} |")
    return salida


def pagina_idioma(codigo, datos):
    nombre, propio, rtl = IDIOMAS[codigo]
    modernas = {c["id"]: c for c in datos["causas_modernas"]}
    filas = sorted((f for f in datos["causas_historicas"] if f["idioma"] == codigo),
                   key=lambda f: (f["termino"].casefold(), f["causa_id"]))
    lineas = [
        f"# Causas de defunción históricas: {nombre} ({propio}, `{codigo}`)",
        "",
        ENCABEZADO_GENERADO,
        "",
        "> **Borrador.** Lo escribió un asistente de IA y **no ha pasado por una revisión humana ni se prevé una revisión"
        " por hablantes nativos**. Cada término"
        " lleva una **confianza** de su correspondencia con una causa moderna: es una pista para leer un"
        " registro antiguo, **no un diagnóstico**. Ver «Cómo leer una causa de defunción» en el"
        " [README](../README.md).",
        "",
        f"{len(filas)} términos." if filas else "Todavía no hay términos en este idioma.",
        "",
    ]
    if filas:
        corrientes = [f for f in filas if f["causa_id"] not in CAUSAS_DELICADAS]
        delicadas = [f for f in filas if f["causa_id"] in CAUSAS_DELICADAS]
        if rtl:
            lineas += ['<div dir="rtl">', ""]
        lineas += _tabla_de_causas(corrientes, modernas)
        if delicadas:
            lineas += [
                "",
                "<details>",
                f"<summary>{len(delicadas)} términos de causas delicadas (suicidio, enfermedad mental, sífilis, lepra, parto): "
                "mostrar</summary>",
                "",
                "Son vocabulario de los registros antiguos, no un diagnóstico, y no dicen nada de ninguna persona: están "
                "porque los registros los usaban. Ver [`PRIVACIDAD.md`](../PRIVACIDAD.md), §3.7.",
                "",
                *_tabla_de_causas(delicadas, modernas),
                "",
                "</details>",
            ]
        if rtl:
            lineas += ["", "</div>"]
    return "\n".join(lineas) + "\n"


def indice_idiomas(datos):
    cuenta = Counter(f["idioma"] for f in datos["causas_historicas"])
    lineas = [
        "# Glosario de causas de defunción por idioma",
        "",
        ENCABEZADO_GENERADO,
        "",
        "Una página por idioma, con el código ISO 639-3. Los términos son un **borrador de IA sin revisión humana, y no se prevé una revisión nativa**.",
        "",
        "| Idioma | Código | Términos |",
        "|---|---|---|",
    ]
    for codigo, (nombre, propio, _) in IDIOMAS.items():
        lineas.append(f"| [{nombre} ({propio})]({codigo}.md) | `{codigo}` | {cuenta.get(codigo, 0)} |")
    return "\n".join(lineas) + "\n"


def _anios_de(f):
    if not f["hasta"]:
        return f"{f['desde']}-…"
    return f["desde"] if f["desde"] == f["hasta"] else f"{f['desde']}-{f['hasta']}"


def _donde(f, nombres):
    if f["paises"]:
        return ", ".join(nombres[c] for c in f["paises"].split(";") if c)
    return f["regiones"].replace(";", ", ")


def _con_espacios(n):
    return f"{int(n):,}".replace(",", " ")


def _muertes(f):
    if f["muertes_min"] and f["muertes_min"] == f["muertes_max"]:
        muertes = _con_espacios(f["muertes_min"])
    elif f["muertes_min"]:
        muertes = f"{_con_espacios(f['muertes_min'])}–{_con_espacios(f['muertes_max'])}"
    else:
        muertes = ""
    if f["mortalidad"]:
        return f"{muertes}: {f['mortalidad']}" if muertes else f["mortalidad"]
    return muertes


def tabla_epidemias(datos):
    """epidemias.md: las epidemias en orden cronológico, para leerlas de corrido."""
    nombres = {p["codigo"]: p["nombre"] for p in datos["paises"]}
    lineas = [
        "# Epidemias y pandemias",
        "",
        ENCABEZADO_GENERADO,
        "",
        "En orden cronológico. **Salvo las filas `verificado`, es un borrador de memoria sin comprobar contra una fuente:** "
        "las fechas y las cifras son órdenes de magnitud para saber qué pudo pasar en un año y un lugar, no datos para citar. "
        "`confianza` dice qué tan firme es la fila; con `paises` vacío, la epidemia cubre toda la región.",
        "",
        "| Años | Epidemia | Dónde | Muertes | Confianza | Estado |",
        "|---|---|---|---|---|---|",
    ]
    for f in sorted(datos["epidemias"], key=lambda f: (int(f["desde"]), f["id"])):
        lineas.append(f"| {_anios_de(f)} | {f['nombre']} | {_donde(f, nombres)} | {_muertes(f)} | {f['confianza']} | {f['estado']} |")
    return "\n".join(lineas) + "\n"
