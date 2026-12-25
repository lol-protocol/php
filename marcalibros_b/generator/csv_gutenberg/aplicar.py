"""Aplicar lo rellenado en el CSV a los bloques `gutenberg` de la taxonomía."""
import csv
import re

import yaml

from nucleo.archivos import escribir_atomico
from nucleo.piezas import id_de_pieza, recorrer, recorrer_autores

from .lista import ESTADOS, TAXONOMIA

COLUMNAS_QUE_SE_LEEN = ("pieza", "autor", "estado", "id")


def validar_filas(todas, config):
    """Errores de las filas rellenadas (las que tienen `estado`), con su número de fila en el CSV."""
    piezas = {id_de_pieza(m["id"], a["id"], v) for m, a, v in recorrer(config)}
    autores = {f"{m['id']}/{a['id']}" for m, a in recorrer_autores(config)}
    errores = []
    for n, f in enumerate(todas, 2):  # la fila 1 es la cabecera
        if not f["estado"].strip():
            continue
        est, ident = f["estado"].strip(), f["id"].strip()
        donde = f"fila {n} ({f['pieza'] or f['autor']})"
        if f["pieza"] and f["pieza"] not in piezas:
            errores.append(f"{donde}: pieza desconocida")
        if not f["pieza"] and f["autor"] not in autores:
            errores.append(f"{donde}: autor desconocido")
        if est not in ESTADOS:
            errores.append(f"{donde}: estado «{est}» no válido (verificado | no_disponible)")
        elif est == "verificado" and not re.fullmatch(r"[1-9][0-9]{0,6}", ident):
            errores.append(f"{donde}: «verificado» necesita un id numérico")
        elif est == "no_disponible" and ident:
            errores.append(f"{donde}: «no_disponible» no lleva id")
    return errores


def aplicar_texto(texto, cambios):
    """Sustituye en el texto de la taxonomía los bloques `gutenberg` indicados.
    `cambios`: {clave: (estado, id)} con clave `mov/autor` o la id de la pieza."""
    lineas, mov, autor, v, salida, i = texto.split("\n"), None, None, 0, [], 0
    hechos = set()
    while i < len(lineas):
        linea = lineas[i]
        if (m := re.match(r"^- id: (\S+)", linea)):
            mov = m.group(1)
        elif (m := re.match(r"^  - id: (\S+)", linea)):
            autor, v = m.group(1), 0
        elif re.match(r"^    - id: ", linea):
            v += 1
        sangria = "      " if linea.startswith("    gutenberg_autor:") else "        " if linea.startswith("      gutenberg:") else None
        clave = f"{mov}/{autor}" if linea.startswith("    gutenberg_autor:") else id_de_pieza(mov, autor, v)
        salida.append(linea)
        if sangria and clave in cambios and linea.rstrip().endswith(":"):
            estado, ident = cambios[clave]
            salida += [f"{sangria}id: {ident if ident else 'null'}", f"{sangria}estado: {estado}"]
            i += 2  # se descartan las dos líneas antiguas (id y estado)
            hechos.add(clave)
        i += 1
    faltan = set(cambios) - hechos
    if faltan:
        raise ValueError(f"no se encontró el bloque gutenberg de: {sorted(faltan)}")
    return "\n".join(salida)


def leer_filas(ruta_csv):
    """Las filas del CSV, con «» en las celdas que falten. ValueError si no tiene las columnas que hacen falta."""
    with open(ruta_csv, newline="", encoding="utf-8-sig") as f:  # Excel guarda el CSV con BOM
        cabecera = f.readline()
        f.seek(0)
        lector = csv.DictReader(f, delimiter=";" if ";" in cabecera else ",", restval="")  # con «;» en Excel en español
        faltan = [c for c in COLUMNAS_QUE_SE_LEEN if c not in (lector.fieldnames or [])]
        if faltan:
            raise ValueError(f"al CSV le faltan las columnas {', '.join(faltan)}")
        return list(lector)


def aplicar(ruta_csv, taxonomia=TAXONOMIA, escribir=True):
    """Vuelca las filas rellenadas en la taxonomía. Devuelve los errores; si hay alguno, no escribe nada."""
    try:
        todas = leer_filas(ruta_csv)
    except ValueError as e:  # también un archivo que no es UTF-8
        return [str(e)]
    texto = taxonomia.read_text(encoding="utf-8")
    errores = validar_filas(todas, yaml.safe_load(texto))
    if errores:
        return errores
    cambios = {(r["pieza"] or r["autor"]): (r["estado"].strip(), r["id"].strip()) for r in todas if r["estado"].strip()}
    nuevo = aplicar_texto(texto, cambios)
    yaml.safe_load(nuevo)  # sigue siendo YAML válido
    if escribir:
        escribir_atomico(taxonomia, nuevo)
    return []
