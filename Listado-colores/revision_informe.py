"""El informe revisiones.md y el aviso de las revisiones que atender. @deprecated desde el 2026-11-12 (la revisión por hablantes nativos no se mantiene; ver revision.py)."""
from md import celda, orden_idiomas, texto_valido
from revision_datos import ALCANCES, VEREDICTOS
from revision_validar import _lugar, situacion


ETIQUETAS_ATENCION = {"caducada": "caducada(s)", "ya_cambio": "con el dato ya cambiado", "sin_cambio": "corregida(s) sin cambio",
                      "conflicto": "en desacuerdo", "huerfana": "huérfana(s)"}


def aviso(atencion):
    """Una línea para la salida de generar-tabla.py si hay revisiones que atender; "" si no. No hace fallar nada."""
    partes = [f"{len(filas)} {ETIQUETAS_ATENCION[tipo]}" for tipo, filas in atencion.items() if filas]
    return f"Revisiones que atender ({', '.join(partes)}): ver revisiones.md." if partes else ""


def informe(filas, universo_revisable, idiomas, huellas_actuales):
    """El texto de revisiones.md. `idiomas` es la lista [(código, nombre)] de generar-tabla.py."""
    nombres = dict(idiomas)
    atencion, validados, con_dudas = situacion(filas, huellas_actuales)
    total = sum(len(v) for v in universo_revisable.values())
    n_validados, n_dudas = sum(len(v) for v in validados.values()), sum(len(v) for v in con_dudas.values())
    partes = [
        "# Revisión por hablantes nativos",
        "",
        "Generado por `generar-tabla.py` a partir de `revisiones.csv`. No editar a mano.",
        "",
        "Casi todo el contenido de este proyecto (traducciones de nombres, significados, léxico y categorías gramaticales) lo escribió "
        "un asistente de IA y ningún hablante nativo lo ha revisado. `revisiones.csv` es el registro de quién ha revisado qué; este "
        "informe lo resume.",
        "",
        (f"**Estado: {n_validados} de {total} elementos validados y {n_dudas} con dudas o correcciones pendientes.**"
         if n_validados or n_dudas else f"**Estado: ningún elemento revisado todavía (0 de {total}).**"),
        "",
        "## Cómo revisar",
        "",
        "1. Consigue el visor (el artefacto `visor-revision` de la CI en `master`, o `python3 generar-tabla.py --visor visor-revision.html`), "
        "ábrelo en un navegador (no necesita servidor ni conexión), elige tu idioma y lo que vas a revisar.",
        "2. Marca cada elemento: `correcto`, `corregir` (con la corrección propuesta en la nota) o `dudoso`. Escribe tu nombre o alias y la fecha. Cada fila lleva una huella del dato que viste: si el dato cambia después, la revisión caduca.",
        "3. Copia las filas que genera el visor y añádelas al final de `revisiones.csv` (en un PR o pásalas a quien mantiene el proyecto). "
        "El orden de las filas no importa; el generador las valida.",
        "4. Quien mantiene el proyecto aplica las correcciones a los CSV y cambia esas filas de `corregir` a `corregido` (sin tocar la huella: así se ve que el dato cambió).",
        "",
        "Alcances (qué es un elemento):",
        "",
        *[f"- `{a}`: {texto}." for a, texto in ALCANCES.items()],
        "",
        "Veredictos:",
        "",
        *[f"- `{v}`: {texto}." for v, texto in VEREDICTOS.items()],
        "",
        "Una fila por revisor y elemento: si vuelves a revisar algo, edita tu fila. El historial queda en git.",
        "",
        "## Cobertura por idioma",
        "",
        "Elementos validados (solo filas `correcto` o `corregido`) sobre el total de cada alcance, y entre paréntesis los que tienen "
        "dudas o correcciones pendientes (`—` si el idioma no tiene datos de ese alcance).",
        "",
        "| Idioma | " + " | ".join(f"`{a}`" for a in ALCANCES) + " |",
        "|---|" + "---|" * len(ALCANCES),
    ]
    for codigo, nombre in idiomas:
        celdas = []
        for alcance in ALCANCES:
            todos = universo_revisable.get((codigo, alcance))
            if todos is None:
                celdas.append("—")
            else:
                hechos, dudas = len(validados.get((codigo, alcance), ())), len(con_dudas.get((codigo, alcance), ()))
                celdas.append(f"{hechos} de {len(todos)}" + (f" (+{dudas} con dudas)" if dudas else ""))
        partes.append(f"| {nombre} (`{codigo}`) | " + " | ".join(celdas) + " |")
    partes += ["", "## Filas por veredicto", "", "| Veredicto | Filas |", "|---|---|"]
    for veredicto in VEREDICTOS:
        partes.append(f"| `{veredicto}` | {sum(1 for f in filas if f['veredicto'] == veredicto)} |")
    pendientes = [f for f in filas if f["veredicto"] in ("corregir", "dudoso")]
    partes += ["", "## Pendientes", ""]
    if not pendientes:
        partes.append("No hay correcciones propuestas ni dudas por atender.")
    else:
        orden_idioma = orden_idiomas(idiomas)
        orden_alcance = {a: n for n, a in enumerate(ALCANCES)}
        partes += ["| Idioma | Alcance | Elemento | Veredicto | Nota | Revisor | Fecha |", "|---|---|---|---|---|---|---|"]
        for f in sorted(pendientes, key=lambda f: (orden_idioma[f["idioma"]], orden_alcance[f["alcance"]],
                                                    _lugar(universo_revisable, f), f["revisor"].casefold())):
            partes.append(f"| `{f['idioma']}` | `{f['alcance']}` | `{f['elemento']}` | `{f['veredicto']}` | {celda(f['nota'])} | "
                          f"{celda(f['revisor'])} | {f['fecha']} |")
    partes += ["", "## Atención", ""]
    avisos = [
        ("caducada", "Revisiones `correcto` caducadas",
         "El dato cambió después de la revisión: ya no cuentan como revisadas. Hay que volver a revisarlas."),
        ("ya_cambio", "Correcciones o dudas cuyo dato ya cambió",
         "Quizá ya se corrigieron: si es así, cambia la fila a `corregido`."),
        ("sin_cambio", "Filas `corregido` con el dato sin cambios",
         "El dato sigue igual que cuando se revisó: la corrección no parece aplicada."),
        ("conflicto", "Revisores en desacuerdo",
         "Un elemento con `correcto` de una persona y `corregir` o `dudoso` de otra, sobre el dato de hoy."),
        ("huerfana", "Revisiones de elementos que ya no existen",
         "Se renombró o se quitó el elemento (o hay un error de escritura en `elemento`): no cuentan como revisadas. "
         "Corrige la fila o bórrala."),
    ]
    orden_idioma = orden_idiomas(idiomas)
    orden_alcance = {a: n for n, a in enumerate(ALCANCES)}
    hay = False
    for clave, titulo, texto in avisos:
        if not atencion[clave]:
            continue
        hay = True
        partes += [f"### {titulo}", "", texto, "", "| Idioma | Alcance | Elemento | Veredicto | Revisor | Fecha |", "|---|---|---|---|---|---|"]
        for f in sorted(atencion[clave], key=lambda f: (orden_idioma[f["idioma"]], orden_alcance[f["alcance"]],
                                                         _lugar(universo_revisable, f), f["revisor"].casefold())):
            partes.append(f"| `{f['idioma']}` | `{f['alcance']}` | `{f['elemento']}` | `{f['veredicto']}` | {celda(f['revisor'])} | {f['fecha']} |")
        partes.append("")
    if not hay:
        partes += ["Nada que atender: ninguna revisión caducada, sin aplicar ni en conflicto.", ""]
    return "\n".join(partes)


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
