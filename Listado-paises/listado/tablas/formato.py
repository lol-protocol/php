"""Formato de celdas, tablas y escritura/comprobación de archivos."""
import csv
import io
import unicodedata


def si_no(valor, ascii=False):
    """«sí» o «no» de las tablas; en priorizacion.csv, que es de datos, «si» sin acento."""
    return ("si" if ascii else "sí") if valor else "no"


def clave_nombre(nombre):
    """Orden alfabético de un nombre sin tener en cuenta los acentos (Líbano antes que Liberia), el
    mismo de la vista web (localeCompare «es»). Solo la ñ se trata como una n."""
    plano = "".join(c for c in unicodedata.normalize("NFD", nombre) if not unicodedata.combining(c))
    return (plano.casefold(), nombre)


def numero(valor):
    """float del valor, o None si está vacío o no es un número (eso lo informa errores_de)."""
    try:
        return float(valor) if valor else None
    except ValueError:
        return None


def celda(valor, vacio="—"):
    return valor if valor else vacio


def texto_csv(columnas, filas):
    salida = io.StringIO()
    escritor = csv.DictWriter(salida, fieldnames=columnas)
    escritor.writeheader()
    escritor.writerows(filas)
    return salida.getvalue()


def celda_md(texto):
    """Un texto dentro de una celda de tabla Markdown: «|» y los saltos de línea la romperían."""
    return texto.replace("|", "\\|").replace("\r", " ").replace("\n", " ")


def tabla_md(titulo, nota, enc, filas):
    lineas = [f"# {titulo}", "", f"> {nota}", "",
              "| " + " | ".join(enc) + " |",
              "|" + "|".join(["---"] * len(enc)) + "|"]
    for celdas in filas:
        lineas.append("| " + " | ".join(celda_md(c) for c in celdas) + " |")
    return "\n".join(lineas) + "\n"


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
        with ruta.open("w", encoding="utf-8", newline="") as f:
            f.write(texto)
    return []


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
