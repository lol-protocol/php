"""Los textos fijos de revisiones.md (encabezado, instrucciones y avisos) y las etiquetas del aviso de generar-tabla.py. @deprecated desde el 2026-11-12 (ver revision.py)."""
from revision_datos import ALCANCES, VEREDICTOS

ETIQUETAS_ATENCION = {"caducada": "caducada(s)", "ya_cambio": "con el dato ya cambiado", "sin_cambio": "corregida(s) sin cambio",
                      "conflicto": "en desacuerdo", "huerfana": "huérfana(s)"}


def encabezado(n_validados, n_dudas, total):
    """El título, el aviso de origen y la línea de estado."""
    return [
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
    ]


def como_revisar():
    """Las instrucciones para revisar y la lista de alcances y veredictos."""
    return [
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
    ]


AVISOS = [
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


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
