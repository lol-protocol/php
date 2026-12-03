"""La página de cada idioma (por-idioma/<código>.md) y el índice colores-por-idioma.md."""
from constantes import *  # noqa: F401,F403
from validadores import alias_de, hex_de_concepto, ids_de
from paginas_tablas import etiqueta_base, tabla_culturales, tabla_lexico


def pagina_idioma(codigo, etiqueta, anotada, significados, lexico, completa, evidencia, culturales, alias=None):
    """Página con nombre, hex, alias y los dos significados de los 148 colores en un idioma."""
    es = codigo == "es"
    alias = alias_de(anotada) if alias is None else alias
    # En inglés la columna de nombre es la forma natural (con espacios); en los demás, la traducción.
    columna_nombre = "Forma natural" if codigo == "en" else "Nombre"
    cabecera = (f"| Inglés | {columna_nombre} | Hex | Alias | Significado psicológico | Significado místico "
                "| Base psicológica | Base mística |")
    separador = "|---|---|---|---|---|---|---|---|"
    partes = [
        f"# Colores con nombre en {etiqueta} (`{codigo}`)",
        "",
        "Generado por `generar-tabla.py` a partir de `colores.csv`"
        + ("." if es else " y `significados-idiomas.csv`. No editar a mano."),
        "",
        "Las traducciones son propuestas y no están revisadas por hablantes nativos."
        if not es else "Los nombres y los significados en español son el original de `colores.csv`.",
        "Alias: otros colores CSS con exactamente el mismo hex (`gray` y `grey`; `aqua` y `cyan`; `fuchsia` y `magenta`).",
        "Base: en qué se apoya cada significado (ver [referencias](../referencias.md) y el README). «Hay estudios» indica que existen "
        "estudios sobre ese color, no que el texto resuma sus resultados; «derivado» quiere decir que lo extrapoló el autor.",
        "Volver al [índice de idiomas](../colores-por-idioma.md) o al [README](../README.md).",
        "",
        cabecera,
        separador,
    ]
    for f in anotada:
        nombre = f["nombre_ingles"]
        e = evidencia[nombre]
        if es:
            psicologico, mistico = f["significado_psicologico"], f["significado_mistico"]
        else:
            psicologico, mistico = significados[(codigo, nombre)]
        celdas = [
            f"`{nombre}`",
            f["forma_natural_en"] if codigo == "en" else f[f"nombre_{codigo}"],
            f"`{f['hex']}`",
            ", ".join(f"`{otro}`" for otro, _ in alias[nombre]),
            psicologico,
            mistico,
            etiqueta_base(e["base_psicologico"], e["referencias_psicologico"], BASE_PSICOLOGICO, "../"),
            etiqueta_base(e["base_mistico"], e["referencias_mistico"], BASE_MISTICO, "../"),
        ]
        partes.append("| " + " | ".join(celdas) + " |")
    partes += [
        "",
        f"## Matices culturales ({etiqueta})",
        "",
        tabla_culturales(codigo, culturales),
        "",
        f"## Léxico básico en {etiqueta}",
        "",
        "Términos de color de uso real, con su forma base y las formas que puede tomar. La forma base es la de un diccionario; "
        "las flexiones solo incluyen el nominativo en los idiomas con casos. Detalles en el README.",
        "",
        tabla_lexico(codigo, lexico, anotada, completa),
        "",
    ]
    return "\n".join(partes)


def indice_idiomas(anotada):
    partes = [
        "# Colores con nombre por idioma",
        "",
        "Generado por `generar-tabla.py`. No editar a mano.",
        "",
        f"Un archivo por idioma, con los {len(anotada)} colores CSS: su nombre, su valor hex y sus significados "
        "psicológico y místico en ese idioma. Las traducciones son propuestas y no están revisadas "
        "por hablantes nativos. La tabla en español está también en el [README](README.md).",
        "",
        "| Código | Idioma | Archivo |",
        "|---|---|---|",
    ]
    for codigo, etiqueta in IDIOMAS:
        partes.append(f"| `{codigo}` | {etiqueta} | [por-idioma/{codigo}.md](por-idioma/{codigo}.md) |")
    partes.append("")
    return "\n".join(partes)


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
