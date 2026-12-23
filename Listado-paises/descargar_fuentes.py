#!/usr/bin/env python3
"""Baja las fuentes de Listado-paises, fijadas por commit, y comprueba su SHA-256.

Uso (desde esta carpeta):

    python3 descargar_fuentes.py --destino /tmp/fuentes            # baja y verifica
    python3 descargar_fuentes.py --destino /tmp/fuentes --rehacer  # además rehace los datos
    python3 descargar_fuentes.py --destino /tmp/fuentes --escribir-manifiesto

Cada archivo se compara con datos/estaticos/fuentes.sha256; si alguno no coincide, el script se detiene. Con
--rehacer corre preparar_datos.py, historia_poblacion.py, preparar_lenguas.py, preparar_mapa.py
y generar_tabla.py sobre lo bajado: si las fuentes son las mismas, los archivos del proyecto
deben quedar idénticos (la CI lo comprueba con git status). --escribir-manifiesto rehace
fuentes.sha256 con lo bajado; úsalo solo al cambiar de versión una fuente.

Solo biblioteca estándar.
"""
import argparse
import json
from pathlib import Path

from listado.descarga import manifiesto
from listado.descarga.catalogo import FIJAS, UD_VERSION, fuentes_ud
from listado.descarga.pasos import rehacer
from listado.descarga.red import bajar_todas


def main(argv=None):
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    ap.add_argument("--destino", required=True, help="carpeta donde se bajan las fuentes")
    ap.add_argument("--rehacer", action="store_true", help="rehace los datos del proyecto con lo bajado")
    ap.add_argument("--escribir-manifiesto", action="store_true", help="reescribe fuentes.sha256")
    args = ap.parse_args(argv)
    destino = Path(args.destino).resolve()

    bajar_todas(FIJAS, destino)
    # Los treebanks de UD salen de la lista de la versión, que acaba de bajarse.
    treebanks = json.loads((destino / "releases.json").read_text(encoding="utf-8"))["releases"][UD_VERSION]["treebanks"]
    de_ud = fuentes_ud(treebanks)
    bajar_todas(de_ud, destino)

    sumas = manifiesto.sumas_de(destino)
    manifiesto.sin_sobrantes(sumas, {**FIJAS, **de_ud})
    (manifiesto.escribir if args.escribir_manifiesto else manifiesto.comprobar)(sumas)
    if args.rehacer:
        rehacer(destino)


if __name__ == "__main__":
    main()
