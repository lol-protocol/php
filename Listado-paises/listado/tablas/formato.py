"""Formato de celdas, tablas y escritura/comprobación de archivos."""
import unicodedata

from listado.comun import escribir_texto


def si_no(valor, sin_acento=False):
    """«sí» o «no» de las tablas; en priorizacion.csv, que es de datos, «si» sin acento."""
    return ("si" if sin_acento else "sí") if valor else "no"


def clave_nombre(nombre):
    """Orden alfabético de un nombre sin tener en cuenta los acentos (Líbano antes que Liberia), el
    mismo de la vista web (localeCompare «es»). Solo la ñ se trata como una n."""
    plano = "".join(c for c in unicodedata.normalize("NFD", nombre) if not unicodedata.combining(c))
    return (plano.casefold(), nombre)


def numero(valor):
    """float del valor, o None si está vacío o no es un número (eso lo informa errores_de_fila)."""
    try:
        return float(valor) if valor else None
    except ValueError:
        return None


def celda(valor, vacio="—"):
    return valor if valor else vacio


def celda_md(texto):
    """Un texto dentro de una celda de tabla Markdown: «|» y los saltos de línea la romperían."""
    return texto.replace("|", "\\|").replace("\r", " ").replace("\n", " ")


def lineas_de_tabla(encabezados, filas):
    """Las líneas de una tabla Markdown, con cada celda escapada."""
    lineas = ["| " + " | ".join(encabezados) + " |", "|" + "|".join(["---"] * len(encabezados)) + "|"]
    return lineas + ["| " + " | ".join(celda_md(c) for c in celdas) + " |" for celdas in filas]


def tabla_md(titulo, nota, encabezados, filas):
    return "\n".join([f"# {titulo}", "", f"> {nota}", "", *lineas_de_tabla(encabezados, filas)]) + "\n"


def comprobar_o_escribir(archivos, comprobar):
    """Compara contra el disco o escribe los archivos generados (ruta, contenido) de este script.

    newline="" conserva el CRLF/LF exacto de priorizacion.csv al comparar y al escribir. Con
    comprobar=True no escribe nada: devuelve los nombres que no coinciden con lo que hay en disco o
    que faltan (vacía si todo está al día). Con comprobar=False escribe cada archivo y devuelve [].
    """
    if comprobar:
        desactualizadas = []
        for ruta, texto in archivos:
            if not ruta.exists():
                desactualizadas.append(ruta.name)
                continue
            with ruta.open(encoding="utf-8", newline="") as f:
                if f.read() != texto:
                    desactualizadas.append(ruta.name)
        return desactualizadas
    for ruta, texto in archivos:
        ruta.parent.mkdir(parents=True, exist_ok=True)
        escribir_texto(ruta, texto)
    return []
