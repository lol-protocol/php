"""El informe revisiones.md y el aviso de las revisiones que atender. @deprecated desde el 2026-11-12 (la revisión por hablantes nativos no se mantiene; ver revision.py)."""
from md import celda, orden_idiomas
from revision_datos import ALCANCES, VEREDICTOS
from revision_texto import AVISOS, ETIQUETAS_ATENCION, como_revisar, encabezado
from revision_validar import _lugar, situacion


def aviso(atencion):
    """Una línea para la salida de generar-tabla.py si hay revisiones que atender; "" si no. No hace fallar nada."""
    partes = [f"{len(filas)} {ETIQUETAS_ATENCION[tipo]}" for tipo, filas in atencion.items() if filas]
    return f"Revisiones que atender ({', '.join(partes)}): ver revisiones.md." if partes else ""


def _cobertura(idiomas, universo_revisable, validados, con_dudas):
    """La tabla de cobertura por idioma."""
    partes = [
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
    return partes


def _veredictos(filas):
    """La tabla de filas por veredicto."""
    partes = ["", "## Filas por veredicto", "", "| Veredicto | Filas |", "|---|---|"]
    for veredicto in VEREDICTOS:
        partes.append(f"| `{veredicto}` | {sum(1 for f in filas if f['veredicto'] == veredicto)} |")
    return partes


def _pendientes(filas, orden):
    """Las correcciones y dudas por atender, ordenadas por `orden`."""
    pendientes = [f for f in filas if f["veredicto"] in ("corregir", "dudoso")]
    partes = ["", "## Pendientes", ""]
    if not pendientes:
        return partes + ["No hay correcciones propuestas ni dudas por atender."]
    partes += ["| Idioma | Alcance | Elemento | Veredicto | Nota | Revisor | Fecha |", "|---|---|---|---|---|---|---|"]
    for f in sorted(pendientes, key=orden):
        partes.append(f"| `{f['idioma']}` | `{f['alcance']}` | `{f['elemento']}` | `{f['veredicto']}` | {celda(f['nota'])} | "
                      f"{celda(f['revisor'])} | {f['fecha']} |")
    return partes


def _atencion(atencion, orden):
    """Las revisiones que atender, una tabla por tipo; o la frase de que no hay nada."""
    partes = ["", "## Atención", ""]
    hay = False
    for clave, titulo, texto in AVISOS:
        if not atencion[clave]:
            continue
        hay = True
        partes += [f"### {titulo}", "", texto, "", "| Idioma | Alcance | Elemento | Veredicto | Revisor | Fecha |", "|---|---|---|---|---|---|"]
        for f in sorted(atencion[clave], key=orden):
            partes.append(f"| `{f['idioma']}` | `{f['alcance']}` | `{f['elemento']}` | `{f['veredicto']}` | {celda(f['revisor'])} | {f['fecha']} |")
        partes.append("")
    if not hay:
        partes += ["Nada que atender: ninguna revisión caducada, sin aplicar ni en conflicto.", ""]
    return partes


def informe(filas, universo_revisable, idiomas, huellas_actuales):
    """El texto de revisiones.md. `idiomas` es la lista [(código, nombre)] de generar-tabla.py."""
    orden_idioma = orden_idiomas(idiomas)
    orden_alcance = orden_idiomas(ALCANCES)

    def orden(f):
        return (orden_idioma[f["idioma"]], orden_alcance[f["alcance"]], _lugar(universo_revisable, f), f["revisor"].casefold())

    atencion, validados, con_dudas = situacion(filas, huellas_actuales)
    total = sum(len(v) for v in universo_revisable.values())
    n_validados, n_dudas = sum(len(v) for v in validados.values()), sum(len(v) for v in con_dudas.values())
    partes = (encabezado(n_validados, n_dudas, total) + como_revisar() + _cobertura(idiomas, universo_revisable, validados, con_dudas)
              + _veredictos(filas) + _pendientes(filas, orden) + _atencion(atencion, orden))
    return "\n".join(partes)


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
