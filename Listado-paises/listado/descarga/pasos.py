"""Rehacer los datos del proyecto con las fuentes bajadas: los scripts, en orden, con sus argumentos."""
import subprocess
import sys

from listado.rutas import CARPETA_PROYECTO


def pasos(destino):
    """[script, argumentos...] de cada paso, con las fuentes bajadas a `destino`."""
    d = lambda nombre: str(destino / nombre)
    return [
        ["preparar_datos.py", "--co2", d("owid-co2-data.csv"), "--maddison", d("maddison-2020.csv"),
         "--hyde", d("hyde-regiones.csv"), "--clio", d("clio-infra.csv"),
         "--natalidad-gapminder", d("natalidad-gapminder.csv"), "--fecundidad-gapminder", d("fecundidad-gapminder.csv"),
         "--idh", d("idh-gapminder.csv"), "--alfabetizacion", d("alfabetizacion-gapminder.csv"),
         "--internet", d("internet-gapminder.csv"), "--emigrantes", d("emigrantes-gapminder.csv"),
         "--poblacion-gapminder", d("poblacion-gapminder.csv"), "--poblacion-owid", d("poblacion-owid.csv"),
         "--libertad", d("libertad-gapminder.csv"),
         "--democracia", d("democracia-gapminder.csv"), "--corrupcion", d("corrupcion-owid.csv"),
         "--pib-ppa", d("pib-ppa-gapminder.csv"), "--pib-pc-bm", d("pib-pc.csv"), "--poblacion-bm", d("population.csv"),
         "--natalidad-bm", d("natalidad-bm.json")],
        ["historia_poblacion.py"],
        ["preparar_lenguas.py", "--ud-stats", d("ud-stats"), "--ud-codigos", d("codes_and_flags.yaml"),
         "--masakhapos", d("masakhane-pos"), "--common-crawl", d("languages.csv")],
        ["preparar_mapa.py", "--natural-earth", d("ne_50m_admin_0_countries.geojson")],
        ["generar_tabla.py"],
    ]


def rehacer(destino):
    for paso in pasos(destino):
        subprocess.run([sys.executable, str(CARPETA_PROYECTO / paso[0]), *paso[1:]], cwd=CARPETA_PROYECTO, check=True)
