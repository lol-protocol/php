"""El informe auditoria-nombres.md con los nombres sospechosos de la lista completa."""
import unicodedata
from md import celda
from auditoria_analisis import COMPROBACIONES, DEFECTOS, EJEMPLOS, MAXIMO_LISTA, analizar


def _nombres_md(nombres):
    return ", ".join(f"«{celda(n)}»" for n in nombres)


def _miles(n):
    return f"{n:,}".replace(",", ".")


def _porcentaje(parte, total):
    return f"{100 * parte / total:.1f}".replace(".", ",") + " %" if total else "0 %"


def _nombre_del_signo(c):
    return "dígitos del 0 al 9" if c == "0-9" else unicodedata.name(c, "sin nombre").lower()


def _lista(elementos, cabecera, separador, fila_de):
    if not elementos:
        return ["No hay casos.", ""]
    resto = len(elementos) - MAXIMO_LISTA
    return [cabecera, separador, *[fila_de(e) for e in elementos[:MAXIMO_LISTA]], *([f"| ... y {resto} más |"] if resto > 0 else []), ""]


def informe(completa):
    """El texto de auditoria-nombres.md."""
    a = analizar(completa)
    total, curadas = a["total"], a["curadas"]
    distintos = len({f["hex"] for f in completa})
    partes = [
        "# Auditoría de los nombres completos",
        "",
        "Generado por `generar-tabla.py` a partir de `nombres-completos.csv`. No editar a mano.",
        "",
        f"Revisa automáticamente los {_miles(total)} nombres de la lista completa ({_miles(len(curadas))} curados, "
        f"{_porcentaje(len(curadas), total)}): caracteres raros, forma Unicode, mayúsculas, frases, duplicados que solo se distinguen "
        "por un acento o un guion, y hex repetidos. **Marca casos sospechosos; no corrige nada ni decide cuáles son errores**: un hallazgo "
        "es solo un sitio donde mirar, y el generador sigue aceptando el archivo.",
        "",
        "Lo que no hace: no compara los nombres con otra fuente (el README dice que no se verificaron uno a uno) y no distingue el idioma "
        "de cada nombre. La lista no es solo inglés: hay nombres en pinyin con tonos, en hindi transliterado, en español o en francés, "
        "como `Bái Sè White` o `Gulābī Pink`, y un etiquetador debe esperarlos.",
        "",
        "## Comprobaciones",
        "",
        f"Las {DEFECTOS} primeras buscan defectos (lo normal es que no haya ninguno); las demás describen la lista. «Curados» son los que "
        "llevan una `x` en `curada`.",
        "",
        "| Comprobación | Nombres | Curados | Ejemplos |",
        "|---|---|---|---|",
    ]
    for numero, (clave, titulo, _predicado) in enumerate(COMPROBACIONES):
        casos = a["comprobaciones"][clave]
        if numero == DEFECTOS:
            partes.append("| **Descripción de la lista** | | | |")
        partes.append(f"| {titulo} | {len(casos)} | {sum(1 for n in casos if n in curadas)} | {_nombres_md(casos[:EJEMPLOS])} |")
    partes += [
        "", "## Duplicados al normalizar", "",
        "Nombres distintos que son el mismo al pasarlos por la forma normalizada (sin mayúsculas, tildes ni diferencias de guion; "
        "se normaliza todo como inglés). Pueden ser el mismo nombre escrito de dos maneras o dos palabras distintas.", "",
    ]
    partes += _lista(a["duplicados"], "| Nombres |", "|---|", lambda g: f"| {_nombres_md(g)} |")
    partes += ["## Hex repetidos", "", f"Hex distintos: {_miles(distintos)} para {_miles(total)} nombres.", ""]
    partes += _lista(a["hex_repetidos"], "| Hex | Nombres |", "|---|---|", lambda g: f"| `{g[0]}` | {_nombres_md(g[1])} |")
    partes += [
        "## Signos que no son letras", "",
        "Todo carácter que no es una letra ni un espacio, con cuántos nombres lo llevan y un ejemplo. Los dígitos van juntos.", "",
        "| Carácter | Nombre Unicode | Nombres | Ejemplo |", "|---|---|---|---|",
    ]
    for c, lista in sorted(a["signos"].items(), key=lambda par: (-len(par[1]), par[0])):
        mostrado = c if c == "0-9" else f"`{celda(c)}` U+{ord(c):04X}"
        partes.append(f"| {mostrado} | {_nombre_del_signo(c)} | {len(lista)} | {_nombres_md(lista[:1])} |")
    partes += ["", "## Los más largos", "", _nombres_md(a["mas_largos"]) + ".", ""]
    return "\n".join(partes)


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
