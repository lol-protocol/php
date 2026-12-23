"""La vista web: la plantilla con los datos y el mapa incrustados."""
import json
import re
import sys

from listado.comun import filas_csv
from listado.rutas import RUTAS
from listado.tablas.columnas import UMBRAL_GENEALOGIA, UMBRAL_POS
from listado.tablas.escenarios import ESCENARIOS_GEN, ESCENARIOS_POS

# Donde vista_html() pone los datos, y donde empieza el cuerpo de la página en la plantilla.
MARCAS_PLANTILLA = ("/*DATOS*/null", "/*MAPA*/null", "/*ANIOS*/null", "/*ESCENARIOS*/null")
MARCA_PAGINA = '\n<div class="pagina">'


def leer_plantilla(ruta):
    """La plantilla con sus archivos incluidos: cada /*ARCHIVO nombre*/ se cambia por el contenido de ese
    archivo, que está junto a la plantilla (estilos.css y comportamiento.js)."""
    texto = ruta.read_text(encoding="utf-8")
    return re.sub(r"/\*ARCHIVO ([\w.]+)\*/",
                  lambda m: (ruta.parent / m.group(1)).read_text(encoding="utf-8").rstrip("\n"), texto)


def a_json(valor):
    """JSON compacto; «</» no puede aparecer dentro de <script>."""
    return json.dumps(valor, ensure_ascii=False, separators=(",", ":")).replace("</", "<\\/")


def vista_html(registros, anios, documento=True, rutas=RUTAS):
    """La plantilla con los datos y el mapa. documento=False da el fragmento sin <!doctype>, <head> ni <body>,
    para publicarlo donde se agregan solos.

    Cada registro trae el puntaje y la exclusión de cada escenario (eg, ep) y los índices que se
    apartan de los datos (sg): la vista no repite esas reglas en JavaScript."""
    mapa = [[fila["codigo"], fila["trazado"], float(fila["x"]), float(fila["y"])] for fila in filas_csv(rutas.mapa)]
    texto = leer_plantilla(rutas.plantilla_vista)
    # Una marca que falta no daría error al reemplazar: la vista saldría con «null» donde van los datos.
    faltan = [marca for marca in (*MARCAS_PLANTILLA, MARCA_PAGINA) if marca not in texto]
    if faltan:
        sys.exit(f"{rutas.plantilla_vista.name} no tiene las marcas {faltan}: vista.html saldría sin datos")
    texto = (texto.replace("/*DATOS*/null", a_json(registros)).replace("/*MAPA*/null", a_json(mapa))
             .replace("/*ANIOS*/null", a_json(anios))
             .replace("/*ESCENARIOS*/null", a_json({"gen": [n for n, _, _ in ESCENARIOS_GEN],
                                                    "pos": [n for n, _, _ in ESCENARIOS_POS],
                                                    "umbral": {"io": UMBRAL_GENEALOGIA, "ipl": UMBRAL_POS}})))
    if not documento:
        return texto
    cabeza, cuerpo = texto.split(MARCA_PAGINA, 1)
    return ('<!doctype html>\n<html lang="es">\n<head>\n<meta charset="utf-8">\n'
            '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">\n'
            + cabeza + "\n</head>\n<body>\n<div class=\"pagina\">" + cuerpo + "</body>\n</html>\n")
