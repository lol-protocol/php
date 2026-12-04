"""Las páginas Markdown: la de cada idioma, su índice y la tabla de epidemias."""
from collections import Counter
from comun import (
    CALIDADES, CAUSAS_DELICADAS, CONFIANZAS, DATOS, ESTADOS, GRUPOS_CAUSA, HERENCIAS, IDIOMAS, INICIOS, POR_IDIOMA, RAIZ,
    RE_FECHA, RESULTADOS_REVISION, cie10_compacto, escritura_coherente, huella,
    RE_CIE10, RE_ID, RE_MONDO, RE_PAIS, REGIONES, SEXOS, leer_csv,
)


def pagina_idioma(codigo, datos):
    nombre, propio, rtl = IDIOMAS[codigo]
    modernas = {c["id"]: c for c in datos["causas_modernas"]}
    filas = sorted((f for f in datos["causas_historicas"] if f["idioma"] == codigo),
                   key=lambda f: (f["termino"].casefold(), f["causa_id"]))
    lineas = [
        f"# Causas de defunción históricas: {nombre} ({propio}, `{codigo}`)",
        "",
        "<!-- Generado por generar_tabla.py: no lo edites a mano. -->",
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
        def tabla(grupo):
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
        corrientes = [f for f in filas if f["causa_id"] not in CAUSAS_DELICADAS]
        delicadas = [f for f in filas if f["causa_id"] in CAUSAS_DELICADAS]
        if rtl:
            lineas += ['<div dir="rtl">', ""]
        lineas += tabla(corrientes)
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
                *tabla(delicadas),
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
        "<!-- Generado por generar_tabla.py: no lo edites a mano. -->",
        "",
        "Una página por idioma, con el código ISO 639-3. Los términos son un **borrador de IA sin revisión humana, y no se prevé una revisión nativa**.",
        "",
        "| Idioma | Código | Términos |",
        "|---|---|---|",
    ]
    for codigo, (nombre, propio, _) in IDIOMAS.items():
        lineas.append(f"| [{nombre} ({propio})]({codigo}.md) | `{codigo}` | {cuenta.get(codigo, 0)} |")
    return "\n".join(lineas) + "\n"


def tabla_epidemias(datos):
    """epidemias.md: las epidemias en orden cronológico, para leerlas de corrido."""
    nombres = {p["codigo"]: p["nombre"] for p in datos["paises"]}
    lineas = [
        "# Epidemias y pandemias",
        "",
        "<!-- Generado por generar_tabla.py: no lo edites a mano. -->",
        "",
        "En orden cronológico. **Salvo las filas `verificado`, es un borrador de memoria sin comprobar contra una fuente:** "
        "las fechas y las cifras son órdenes de magnitud para saber qué pudo pasar en un año y un lugar, no datos para citar. "
        "`confianza` dice qué tan firme es la fila; con `paises` vacío, la epidemia cubre toda la región.",
        "",
        "| Años | Epidemia | Dónde | Muertes | Confianza | Estado |",
        "|---|---|---|---|---|---|",
    ]
    for f in sorted(datos["epidemias"], key=lambda f: (int(f["desde"]), f["id"])):
        años = f["desde"] if f["desde"] == f["hasta"] else f"{f['desde']}-{f['hasta']}"
        if not f["hasta"]:
            años = f"{f['desde']}-…"
        donde = ", ".join(nombres[c] for c in f["paises"].split(";") if c) if f["paises"] else f["regiones"].replace(";", ", ")
        if f["muertes_min"] and f["muertes_min"] == f["muertes_max"]:
            muertes = f"{int(f['muertes_min']):,}".replace(",", " ")
        elif f["muertes_min"]:
            muertes = f"{int(f['muertes_min']):,}–{int(f['muertes_max']):,}".replace(",", " ")
        else:
            muertes = ""
        if f["mortalidad"]:
            muertes = f"{muertes}: {f['mortalidad']}" if muertes else f["mortalidad"]
        lineas.append(f"| {años} | {f['nombre']} | {donde} | {muertes} | {f['confianza']} | {f['estado']} |")
    return "\n".join(lineas) + "\n"


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
