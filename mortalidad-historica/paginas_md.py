"""Las páginas Markdown del glosario: la de cada idioma y su índice."""
from collections import Counter
from comun import CAUSAS_DELICADAS, IDIOMAS
from md import cabecera, documento, tabla
from textos import cie10_compacto


def _tabla_de_causas(grupo, modernas):
    """Las líneas Markdown de una tabla de términos históricos; `modernas` es {id: fila de causas_modernas}."""
    def fila(f):
        m = modernas[f["causa_id"]]
        rango = f" ({f['desde'] or '…'}–{f['hasta'] or '…'})" if f["desde"] or f["hasta"] else ""
        return [f["termino"], m["nombre_spa"], cie10_compacto(m["cie10"].split(";")), f["confianza"],
                (f["nota"] + rango).strip(), f["estado"]]
    return tabla(["Término", "Causa moderna", "CIE-10", "Confianza", "Nota", "Estado"], [fila(f) for f in grupo])


def pagina_idioma(codigo, datos):
    nombre, propio, rtl = IDIOMAS[codigo]
    modernas = {c["id"]: c for c in datos["causas_modernas"]}
    filas = sorted((f for f in datos["causas_historicas"] if f["idioma"] == codigo),
                   key=lambda f: (f["termino"].casefold(), f["causa_id"]))
    lineas = [
        *cabecera(f"Causas de defunción históricas: {nombre} ({propio}, `{codigo}`)"),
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
    return documento(lineas)


def indice_idiomas(datos):
    cuenta = Counter(f["idioma"] for f in datos["causas_historicas"])
    return documento([
        *cabecera("Glosario de causas de defunción por idioma"),
        "Una página por idioma, con el código ISO 639-3. Los términos son un **borrador de IA sin revisión humana, y no se prevé una revisión nativa**.",
        "",
        *tabla(["Idioma", "Código", "Términos"],
               [[f"[{nombre} ({propio})]({codigo}.md)", f"`{codigo}`", cuenta.get(codigo, 0)]
                for codigo, (nombre, propio, _) in IDIOMAS.items()]),
    ])
