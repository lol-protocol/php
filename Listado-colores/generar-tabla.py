#!/usr/bin/env python3
"""Valida los CSV de Listado-colores y genera lo que sale de ellos: la tabla del README.md, las páginas por idioma, los
informes, los exportes para PLN (jsonl, gazetteer, spaCy, léxico UD) y el manifiesto con la versión de los datos.

Qué contiene cada CSV y cada archivo generado está en el README.md («Archivos»); este archivo solo arma las rutas y llama
al programa (codigo/generacion/programa.py). Los módulos están en las carpetas de codigo/ (ver codigo/__init__.py).

Uso:
  python3 generar-tabla.py                   valida los CSV y regenera los archivos generados
  python3 generar-tabla.py --comprobar       valida y sale con error si los archivos generados no están al día
  python3 generar-tabla.py --sqlite ruta.db  valida los CSV y construye una base SQLite (no regenera nada más)
  python3 generar-tabla.py --conllu ruta.conllu  valida y escribe las frases de ejemplo en CoNLL-U (no regenera nada más)
  python3 generar-tabla.py --visor ruta.html     valida y escribe el visor de revisión, un HTML sin dependencias (no regenera nada más)
"""
import sys
from pathlib import Path

CARPETA = Path(__file__).resolve().parent
sys.dont_write_bytecode = True  # no dejar __pycache__ en la carpeta al importar los módulos de al lado
sys.path.insert(0, str(CARPETA))
import codigo  # noqa: E402,F401  (deja en sys.path las carpetas de codigo/)
from rutas import rutas_de  # noqa: E402
from constantes import *  # noqa: E402,F401,F403  (re-exportado: las pruebas y los scripts lo leen como gt.IDIOMAS, etc.)
from validadores import *  # noqa: E402,F401,F403
from cercania import *  # noqa: E402,F401,F403
from paginas import *  # noqa: E402,F401,F403
from lectura_csv import filas_de, leer  # noqa: E402,F401
from escritura import comprobar_o_escribir  # noqa: E402,F401
from construccion import INICIO, FIN, archivos_generados, construir_datos, patron_del_readme, resumen_de  # noqa: E402,F401
import lectura  # noqa: E402
import programa  # noqa: E402

# Las rutas (ANOTADA, README…) son constantes de este módulo: las pruebas las cambian para correr main() contra otra carpeta.
globals().update(rutas_de(CARPETA))
NOMBRES_DE_RUTAS = tuple(rutas_de(CARPETA))


def rutas_actuales():
    """Las rutas de archivos de este módulo, como diccionario nombre -> ruta (se leen al llamar, para que las pruebas las cambien)."""
    return {nombre: globals()[nombre] for nombre in NOMBRES_DE_RUTAS}


def leer_completa():
    """Lee nombres-completos.csv (con la cabecera completa o solo con las tres columnas de la fuente)."""
    return lectura.leer_completa(COMPLETA)


def main():
    return programa.ejecutar(rutas_actuales(), sys.argv)


if __name__ == "__main__":
    sys.exit(main())
