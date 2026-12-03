"""El informe categorias.md: las categorías gramaticales por concepto."""
from md import celda, orden_idiomas, texto_valido
from categorias_validar import UPOS


def por_concepto(filas):
    """{(idioma, concepto): [filas]} en el orden del archivo."""
    resultado = {}
    for f in filas:
        resultado.setdefault((f["idioma"], f["concepto"]), []).append(f)
    return resultado


def informe(filas, idiomas):
    """El texto de categorias.md. `idiomas` es la lista [(código, nombre)] de generar-tabla.py."""
    nombres = dict(idiomas)
    presentes = [c for c, _ in idiomas if any(f["idioma"] == c for f in filas)]
    agrupadas = por_concepto(filas)
    partes = [
        "# Categorías gramaticales de las palabras de color",
        "",
        "Generado por `generar-tabla.py` a partir de `categorias.csv`. No editar a mano.",
        "",
        "Muchas palabras de color son también sustantivos, nombres propios o verbos (`coral`, `lime`, `tan`, `peru`, `violet`, `lima`). "
        "Para cada palabra de color de una sola palabra, las categorías gramaticales con que puede aparecer en un texto (las de "
        "[Universal Dependencies](https://universaldependencies.org/u/pos/): `ADJ` adjetivo, `NOUN` sustantivo, `PROPN` nombre propio y "
        "`VERB` verbo) y una frase de ejemplo por categoría.",
        "",
        "Límites:",
        "",
        "- Cubre dos idiomas: inglés (los nombres CSS de una sola palabra y los términos del léxico básico que no son CSS) y español "
        "(los lemas de una sola palabra del léxico básico). Las palabras compuestas (`azul marino`, `light blue`) no entran.",
        "- Son las lecturas **posibles** de la palabra, no cuántas veces ocurre cada una, y cada frase es un ejemplo, no el único uso. "
        "No se distingue el sentido: `coral` sustantivo es el animal y el color.",
        "- Hay casos discutibles: un sustantivo que modifica a otro (`a linen shirt`) puede etiquetarse `NOUN` o `ADJ` según el criterio; "
        "los ejemplos de `ADJ` en inglés usan la palabra como color en una posición clara (`painted the walls linen`).",
        "- Nueve nombres CSS casi no se usan como color fuera de CSS (`cornsilk`, `firebrick`, `gainsboro`, `goldenrod`, `moccasin`, "
        "`peru`, `snow`, `thistle`, `tomato`): su ejemplo de `ADJ` habla de una página web (`The header is thistle`), porque en "
        "otro contexto no sonaría natural. Es uso de nombre CSS, no de lengua corriente.",
        "- Está escrito por un asistente de IA y ningún hablante nativo lo ha revisado.",
        "",
        "## Resumen",
        "",
        "| Idioma | Palabras | " + " | ".join(f"`{u}`" for u in UPOS) + " | Con más de una categoría |",
        "|---|---|" + "---|" * len(UPOS) + "---|",
    ]
    for codigo in presentes:
        propias = {c: lista for (i, c), lista in agrupadas.items() if i == codigo}
        cuentas = [sum(1 for lista in propias.values() for f in lista if f["categoria"] == u) for u in UPOS]
        varias = sum(1 for lista in propias.values() if len(lista) > 1)
        partes.append(f"| {nombres[codigo]} (`{codigo}`) | {len(propias)} | " + " | ".join(map(str, cuentas)) + f" | {varias} |")
    partes.append("")
    for codigo in presentes:
        partes += [f"## {nombres[codigo]} (`{codigo}`)", "", "| Concepto | Forma | Categoría | Ejemplo |", "|---|---|---|---|"]
        for f in (f for f in filas if f["idioma"] == codigo):
            partes.append(f"| `{f['concepto']}` | {celda(f['forma'])} | `{f['categoria']}` | {celda(f['ejemplo'])} |")
        partes.append("")
    return "\n".join(partes)


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
