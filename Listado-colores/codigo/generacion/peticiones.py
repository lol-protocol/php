"""Lo que se construye solo a petición, con una bandera y una ruta (--sqlite, --conllu, --visor): no se guarda en el repositorio."""
import sys
from pathlib import Path

import exportes
import revision


def ruta_de(bandera, que):
    """La ruta que sigue a `bandera` en la línea de comandos, o None si no se pasó la bandera."""
    if bandera not in sys.argv:
        return None
    indice = sys.argv.index(bandera)
    if indice + 1 >= len(sys.argv):
        sys.exit(f"{bandera} necesita la ruta {que}: python3 generar-tabla.py {bandera} ruta")
    return sys.argv[indice + 1]


def construir_a_peticion(datos, ruta_plantilla_visor):
    """Lo que se construye a petición (--sqlite, --conllu, --visor) no se guarda en el repositorio: se deriva sin pérdida de los CSV.

    Devuelve el código de salida si se pidió algo, o None si no.
    """
    if ruta := ruta_de("--sqlite", "de la base"):
        conexion = exportes.construir_sqlite(ruta, datos)
        tablas = [fila[0] for fila in conexion.execute("SELECT name FROM sqlite_master WHERE type = 'table' ORDER BY name")]
        conexion.close()
        print(f"Base SQLite en {ruta} con las tablas: {', '.join(tablas)}.")
        return 0
    if ruta := ruta_de("--conllu", "del archivo CoNLL-U"):
        Path(ruta).write_text(exportes.ejemplos_conllu(datos), encoding="utf-8")
        print(f"{len(datos['categorias'])} frases de ejemplo en CoNLL-U en {ruta}.")
        return 0
    if ruta := ruta_de("--visor", "del archivo HTML"):
        Path(ruta).write_text(revision.visor_html(datos, ruta_plantilla_visor.read_text(encoding="utf-8")), encoding="utf-8")
        print(f"Visor de revisión en {ruta}: ábrelo en un navegador.")
        return 0
    return None
