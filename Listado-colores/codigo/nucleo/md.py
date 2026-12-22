"""Ayudas comunes de los módulos de esta carpeta (ambiguedad, auditoria, categorias, exportes y revision).

Solo biblioteca estándar. Antes cada módulo tenía su copia de `celda`; una corrección en una dejaba las otras viejas.
"""
import csv
import io


def celda(texto):
    """El texto como celda de una tabla Markdown: sin `|` ni saltos de línea, que partirían la fila."""
    return str(texto).replace("|", "&#124;").replace("\n", " ")


def texto_valido(valor, prohibidos="|\n", sin_espacios_sobrantes=False):
    """Si un texto de un CSV sirve como celda: no vacío, sin ninguno de los `prohibidos` y, si se pide, sin espacios al borde.

    Los validadores repetían esta comprobación con pequeñas variantes (qué caracteres se prohíben y si importan los espacios).
    """
    return (bool(valor.strip()) and not any(c in valor for c in prohibidos)
            and not (sin_espacios_sobrantes and valor != valor.strip()))


def orden_idiomas(idiomas):
    """{código: posición} de una lista de códigos o de pares (código, nombre), en el orden de generar-tabla.py."""
    return {(i[0] if isinstance(i, tuple) else i): n for n, i in enumerate(idiomas)}


def tsv(cabecera, filas):
    """Una tabla como TSV (separador tab, saltos `\\n`, sin comillas): la forma de los exportes de gazetteer y de léxico UD."""
    salida = io.StringIO()
    escritor = csv.writer(salida, delimiter="\t", lineterminator="\n", quoting=csv.QUOTE_NONE, escapechar="\\")
    escritor.writerow(cabecera)
    escritor.writerows(filas)
    return salida.getvalue()


def codigos_de(idiomas):
    """Los códigos de una lista de pares (código, nombre), en el orden de generar-tabla.py."""
    return [c for c, _ in idiomas]


def tabla_md(cabecera, filas, vacio=None):
    """Una tabla Markdown como lista de líneas: cabecera, separador y una línea por fila.

    La cabecera y cada fila son listas de celdas ya escritas (con `celda()` si traen texto libre); una celda `None` sale sin texto (`| |`) y una `""`, con sus dos espacios (`|  |`).
    Con `vacio` (un texto) y sin filas, devuelve solo ese texto en lugar de una tabla sin filas.
    Los informes armaban a mano la cabecera, el `|---|---|` y cada fila, con la cuenta de columnas repetida en tres sitios.
    """
    def linea(celdas):
        return "|" + "".join(" |" if c is None else f" {c} |" for c in celdas)

    if vacio is not None and not filas:
        return [vacio]
    return [linea(cabecera), "|" + "---|" * len(cabecera), *[linea(f) for f in filas]]


def relativa(ruta, base):
    """La ruta relativa a `base`, con `/` en cualquier sistema: la forma en que los informes y el manifiesto nombran un archivo."""
    return ruta.relative_to(base).as_posix()


def exportables(espacio, modulo):
    """Lo que un módulo reexporta con `import *`: lo definido en él (constantes y funciones propias), no lo importado.

    Cada módulo escribía la misma lista por comprensión (27 veces); se usa como `__all__ = exportables(globals(), __name__)`.
    """
    return [n for n, v in list(espacio.items())
            if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == modulo)]
