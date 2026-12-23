"""Aplicar lo rellenado en el CSV a los bloques `gutenberg` de la taxonomía."""
import csv
import re

import yaml

from .lista import ESTADOS, TAXONOMIA


def validar_filas(todas, config):
    """Errores de las filas rellenadas (las que tienen `estado`), con su número de fila en el CSV."""
    piezas = {f"{m['id']}-{a['id']}-{v:02d}" for m in config["movimientos"] for a in m["autores"]
              for v in range(1, len(a.get("obras", [])) + 1)}
    autores = {f"{m['id']}/{a['id']}" for m in config["movimientos"] for a in m["autores"]}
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
        clave = f"{mov}/{autor}" if linea.startswith("    gutenberg_autor:") else f"{mov}-{autor}-{v:02d}"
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


def aplicar(ruta_csv, taxonomia=TAXONOMIA, escribir=True):
    config = yaml.safe_load(taxonomia.read_text(encoding="utf-8"))
    with open(ruta_csv, newline="", encoding="utf-8-sig") as f:  # Excel guarda el CSV con BOM
        todas = list(csv.DictReader(f))
    rellenas = [r for r in todas if r["estado"].strip()]
    errores = validar_filas(todas, config)
    if errores:
        return errores
    cambios = {(r["pieza"] or r["autor"]): (r["estado"].strip(), r["id"].strip()) for r in rellenas}
    nuevo = aplicar_texto(taxonomia.read_text(encoding="utf-8"), cambios)
    yaml.safe_load(nuevo)  # sigue siendo YAML válido
    if escribir:
        taxonomia.write_text(nuevo, encoding="utf-8")
    return []
