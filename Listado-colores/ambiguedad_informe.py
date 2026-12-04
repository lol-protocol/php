"""El informe ambiguedad.md: las formas ambiguas por idioma y por banda de distancia."""
from md import celda, orden_idiomas
from ambiguedad_calculo import LISTAS, NOMBRES_BANDAS, banda, calcular


def _colores_md(colores):
    return " · ".join(f"{', '.join('`' + c + '`' for c in conceptos)} `{color}`" for color, conceptos in colores)


def _formas_md(formas):
    return ", ".join(f"«{celda(f)}»" for f in formas)


def _idiomas_md(idiomas, con_formas):
    partes = []
    for idioma, formas, colores in idiomas:
        etiqueta = f"`{idioma}`" + (f" {_formas_md(formas)}" if con_formas else "")
        partes.append(f"{etiqueta}: {_colores_md(colores)}")
    return "; ".join(partes)


def informe(filas, idiomas):
    """El texto de ambiguedad.md. `idiomas` es la lista [(código, nombre)] de generar-tabla.py."""
    codigos = [c for c, _ in idiomas]
    listas = calcular(filas, codigos)
    por_banda = {nombre: {b: sum(1 for e in listas[nombre] if banda(e["delta"]) == b) for b in NOMBRES_BANDAS} for nombre, _ in LISTAS}
    partes = [
        "# Ambigüedad de las formas de color",
        "",
        "Generado por `generar-tabla.py`. No editar a mano.",
        "",
        "Una forma es *ambigua* si en el gazetteer (`exportes/gazetteer.tsv`) remite a más de un color, es decir, a más de un hex. "
        "Los alias CSS (`gray` y `grey`, `aqua` y `cyan`) comparten hex y no cuentan. Sirve para saber qué formas no bastan "
        "por sí solas para decidir de qué color se habla, y qué traducciones usan la misma palabra para colores distintos.",
        "",
        "Para cada caso se da la distancia máxima CIEDE2000 (ΔE) entre sus colores, con su banda: *casi iguales* (hasta 3), "
        "*parecidos* (hasta 8) y *distintos* (más de 8). Son los umbrales de cercanía del proyecto, no un estándar.",
        "",
        "Límites: solo cubre las formas del gazetteer (los colores CSS en 30 idiomas y el léxico básico). No detecta palabras que, "
        "además de un color, son otra cosa (una flor, una fruta), ni palabras fuera del listado. Parte de las ambigüedades puede "
        "venir de la traducción, que es una propuesta sin revisión de hablantes nativos: una forma que remite a colores muy "
        "distintos en un idioma es una candidata a revisar. Las listas 3 y 4 usan la forma normalizada (ver el README).",
        "",
        "`cobertura.md` cuenta aparte, junto a lo que falta (conceptos sin lema, idiomas sin categorías), los nombres CSS repetidos y "
        "los lemas compartidos: son casos de la lista 1 de este informe (una prueba lo comprueba), no otros distintos.",
        "",
        "## Resumen",
        "",
        "| Lista | Casos | " + " | ".join(NOMBRES_BANDAS) + " |",
        "|---|---|" + "---|" * len(NOMBRES_BANDAS),
    ]
    for numero, (nombre, titulo) in enumerate(LISTAS, start=1):
        partes.append(f"| {numero}. {titulo} | {len(listas[nombre])} | " + " | ".join(str(por_banda[nombre][b]) for b in NOMBRES_BANDAS) + " |")
    cuentas = {codigo: sum(1 for e in listas["dentro"] if e["idioma"] == codigo) for codigo in codigos}
    partes += ["", "Casos de la lista 1 por idioma: " + (", ".join(f"`{c}` {n}" for c, n in cuentas.items() if n) or "ninguno") + ".", ""]

    partes += ["## 1. Dentro de un idioma: una forma, varios colores", ""]
    partes += _tabla(listas["dentro"], "| Idioma | Forma | Colores | ΔE máx. | Banda |", "|---|---|---|---|---|",
                     lambda e: f"| `{e['idioma']}` | {_formas_md([e['forma']])} | {_colores_md(e['colores'])} | {e['delta']:.1f} | {banda(e['delta'])} |")
    partes += ["## 2. Entre idiomas: la misma forma, otro color", ""]
    partes += _tabla(listas["entre"], "| Forma | Colores por idioma | ΔE máx. | Banda |", "|---|---|---|---|",
                     lambda e: f"| {_formas_md([e['forma']])} | {_idiomas_md(e['idiomas'], False)} | {e['delta']:.1f} | {banda(e['delta'])} |")
    partes += ["## 3. Dentro de un idioma, solo al normalizar", ""]
    partes += _tabla(listas["dentro_normalizada"], "| Idioma | Formas | Normalizada | Colores | ΔE máx. | Banda |", "|---|---|---|---|---|---|",
                     lambda e: f"| `{e['idioma']}` | {_formas_md(e['formas'])} | `{celda(e['clave'])}` | {_colores_md(e['colores'])} "
                               f"| {e['delta']:.1f} | {banda(e['delta'])} |")
    partes += ["## 4. Entre idiomas, solo al normalizar", ""]
    partes += _tabla(listas["entre_normalizada"], "| Normalizada | Formas y colores por idioma | ΔE máx. | Banda |", "|---|---|---|---|",
                     lambda e: f"| `{celda(e['clave'])}` | {_idiomas_md(e['idiomas'], True)} | {e['delta']:.1f} | {banda(e['delta'])} |")
    return "\n".join(partes)


def _tabla(elementos, cabecera, separador, fila_de):
    if not elementos:
        return ["No hay casos.", ""]
    return [cabecera, separador, *[fila_de(e) for e in elementos], ""]


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
