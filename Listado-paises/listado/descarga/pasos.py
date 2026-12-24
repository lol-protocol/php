"""Rehacer los datos del proyecto con las fuentes bajadas: los scripts, en orden, con sus argumentos."""
import subprocess
import sys

from listado.descarga.catalogo import FUENTES_DE_DATOS
from listado.rutas import CARPETA_PROYECTO


def pasos(destino):
    """[script, argumentos...] de cada paso, con las fuentes bajadas a `destino`."""
    d = lambda nombre: str(destino / nombre)
    return [
        ["preparar_datos.py", *(x for nombre, (archivo, _) in FUENTES_DE_DATOS.items() for x in (f"--{nombre}", d(archivo)))],
        ["historia_poblacion.py"],
        ["preparar_lenguas.py", "--ud-stats", d("ud-stats"), "--ud-codigos", d("codes_and_flags.yaml"),
         "--masakhapos", d("masakhane-pos"), "--common-crawl", d("languages.csv")],
        ["preparar_mapa.py", "--natural-earth", d("ne_50m_admin_0_countries.geojson")],
        ["generar_tabla.py"],
    ]


def rehacer(destino):
    for paso in pasos(destino):
        subprocess.run([sys.executable, str(CARPETA_PROYECTO / paso[0]), *paso[1:]], cwd=CARPETA_PROYECTO, check=True)
