#!/usr/bin/env python3
"""Valida los CSV de Listado-colores y genera la tabla de README.md y las páginas por idioma.

- colores.csv: tabla anotada, 148 colores CSS con su forma natural en inglés, nombre en 30 idiomas, hex y
  significados en español. Su tabla resumida va en el README. De los hex se sacan los alias (colores CSS
  con el mismo hex, como aqua y cyan, o gray y grey).
- significados-idiomas.csv: los significados de esos 148 colores en los otros 29 idiomas.
- lexico-basico.csv: términos de color de uso real (blanco, azul claro, granate…) en los 30 idiomas, con
  su forma base, flexiones, sinónimos y variantes.
- evidencia.csv: en qué se apoya cada significado (hay estudios, tradición, derivado) y con qué fuentes.
- significados-culturales.csv: matices por ámbito cultural (China, Japón, India…) de algunos colores.
- categorias.csv: las categorías gramaticales (ADJ, NOUN, PROPN, VERB) de las palabras de color de una sola palabra
  en inglés y español, con una frase de ejemplo; se genera categorias.md (ver categorias.py).
- revisiones.csv: el registro de qué elementos han revisado hablantes nativos y con qué resultado (empieza vacío); se
  genera revisiones.md (la cobertura por idioma); el visor para revisar se construye con --visor (ver revision.py).
- referencias.csv: las fuentes citadas por evidencia.csv y significados-culturales.csv; se genera referencias.md.
- nombres-completos.csv: lista completa de nombres con hex. Sus tres primeras columnas son la fuente;
  css_cercano, delta_e y cercania se calculan aquí (color CSS más cercano según CIEDE2000, en colorimetria.py).
- Por cada idioma se genera por-idioma/<código>.md (nombre, hex y los dos significados en ese idioma)
  y colores-por-idioma.md, que es el índice de esas páginas.

- Se generan además exportes/colores.jsonl y exportes/gazetteer.tsv (ver exportes.py) y, a petición, una
  base SQLite, ambiguedad.md (las formas que designan más de un color, ver ambiguedad.py) y exportes/manifiesto.json
  (la versión de CHANGELOG.md y las filas y sumas SHA-256 de los datos, ver manifiesto.py), y auditoria-nombres.md (los
  nombres sospechosos de la lista completa, ver auditoria.py).

Uso:
  python3 generar-tabla.py                   valida los CSV y regenera los archivos generados
  python3 generar-tabla.py --comprobar       valida y sale con error si los archivos generados no están al día
  python3 generar-tabla.py --sqlite ruta.db  valida los CSV y construye una base SQLite (no regenera nada más)
  python3 generar-tabla.py --conllu ruta.conllu  valida y escribe las frases de ejemplo en CoNLL-U (no regenera nada más)
  python3 generar-tabla.py --visor ruta.html     valida y escribe el visor de revisión, un HTML sin dependencias (no regenera nada más)
"""
import csv
import sys
from pathlib import Path

CARPETA = Path(__file__).resolve().parent
DATOS = CARPETA / "datos"  # los CSV que se editan a mano
GENERADO = CARPETA / "generado"  # los informes y páginas Markdown que genera este programa (los exportes de máquina van en exportes/)
sys.dont_write_bytecode = True  # no dejar __pycache__ en la carpeta al importar los módulos de al lado
sys.path.insert(0, str(CARPETA))
import codigo  # noqa: E402,F401  (deja en sys.path las carpetas de codigo/)
import categorias  # noqa: E402  (módulos de codigo/)
import exportes  # noqa: E402
import revision  # noqa: E402

ANOTADA = DATOS / "colores.csv"
COMPLETA = DATOS / "nombres-completos.csv"
SIGNIFICADOS = DATOS / "significados-idiomas.csv"
LEXICO = DATOS / "lexico-basico.csv"
COLISIONES_REVISADAS = DATOS / "colisiones-revisadas.csv"
REFERENCIAS = DATOS / "referencias.csv"
EVIDENCIA = DATOS / "evidencia.csv"
CULTURALES = DATOS / "significados-culturales.csv"
CATEGORIAS = DATOS / "categorias.csv"
CATEGORIAS_MD = GENERADO / "categorias.md"
COBERTURA = GENERADO / "cobertura.md"
REVISIONES = DATOS / "revisiones.csv"
REVISIONES_MD = GENERADO / "revisiones.md"
VISOR_PLANTILLA = CARPETA / "plantillas" / "visor-plantilla.html"
REFS_MD = GENERADO / "referencias.md"
AMBIGUEDAD = GENERADO / "ambiguedad.md"
AUDITORIA = GENERADO / "auditoria-nombres.md"
CHANGELOG = CARPETA / "CHANGELOG.md"
DIR_EXPORTES = CARPETA / "exportes"
README = CARPETA / "README.md"
INDICE = GENERADO / "colores-por-idioma.md"
DIR_IDIOMAS = GENERADO / "por-idioma"

from constantes import *  # noqa: E402,F401,F403  (re-exportado: las pruebas y los scripts lo leen como gt.IDIOMAS, etc.)
from validadores import *  # noqa: E402,F401,F403
from cercania import *  # noqa: E402,F401,F403
from paginas import *  # noqa: E402,F401,F403
from lectura_csv import filas_de, leer  # noqa: E402,F401
from escritura import comprobar_o_escribir  # noqa: E402,F401
from construccion import INICIO, FIN, archivos_generados, construir_datos, patron_del_readme, resumen_de  # noqa: E402,F401
from peticiones import construir_a_peticion  # noqa: E402
from validar_todo import salir_si_hay_errores, validar_todo  # noqa: E402

# Las rutas que usa main(), por nombre. Se leen de este módulo al llamar, para que las pruebas puedan cambiarlas.
NOMBRES_DE_RUTAS = ("CARPETA", "ANOTADA", "COMPLETA", "SIGNIFICADOS", "LEXICO", "REFERENCIAS", "EVIDENCIA", "CULTURALES", "CATEGORIAS",
                    "CATEGORIAS_MD", "COBERTURA", "REVISIONES_MD", "REFS_MD", "AMBIGUEDAD", "AUDITORIA", "DIR_EXPORTES",
                    "README", "INDICE", "DIR_IDIOMAS")


def rutas_actuales():
    """Las rutas de archivos de este módulo, como diccionario nombre -> ruta."""
    return {nombre: globals()[nombre] for nombre in NOMBRES_DE_RUTAS}


def leer_completa():
    """Lee nombres-completos.csv con la cabecera completa o solo con las tres columnas de la fuente."""
    with COMPLETA.open(encoding="utf-8", newline="") as f:
        lector = csv.DictReader(f)
        if lector.fieldnames not in (COLUMNAS_FUENTE_COMPLETA, COLUMNAS_COMPLETA):
            sys.exit(f"{COMPLETA.name}: cabecera inesperada {lector.fieldnames}")
        return [{c: fila[c] for c in COLUMNAS_FUENTE_COMPLETA} for fila in filas_de(lector, COMPLETA)]


def leer_todos():
    """Lee los diez CSV. Si varios están mal (cabecera inesperada, fila con campos de más o de menos), los cuenta todos."""
    fallos, leidos = [], {}
    pedidos = (("anotada", leer, (ANOTADA, COLUMNAS_ANOTADA)), ("completa", leer_completa, ()),
               ("traducidos", leer, (SIGNIFICADOS, COLUMNAS_SIGNIFICADOS)), ("lexico", leer, (LEXICO, COLUMNAS_LEXICO)),
               ("referencias", leer, (REFERENCIAS, COLUMNAS_REFERENCIAS)), ("evidencia", leer, (EVIDENCIA, COLUMNAS_EVIDENCIA)),
               ("culturales", leer, (CULTURALES, COLUMNAS_CULTURALES)), ("gramaticales", leer, (CATEGORIAS, categorias.COLUMNAS)),
               ("revisiones", leer, (REVISIONES, revision.COLUMNAS)),
               ("colisiones_revisadas", leer, (COLISIONES_REVISADAS, COLUMNAS_COLISIONES)))
    for nombre, lector, argumentos in pedidos:
        try:
            leidos[nombre] = lector(*argumentos)
        except SystemExit as salida:
            fallos.append(str(salida.code))
    if fallos:
        sys.exit("No se pudieron leer los CSV:\n  " + "\n  ".join(fallos))
    return leidos


def main():
    leidos = leer_todos()
    texto_changelog = CHANGELOG.read_text(encoding="utf-8") if CHANGELOG.exists() else None
    errores, alias, revisable, version = validar_todo(leidos, texto_changelog)
    salir_si_hay_errores(errores)
    texto_readme = README.read_text(encoding="utf-8")
    patron_del_readme(texto_readme)  # sale con error si faltan los marcadores, también antes de las opciones a petición
    cercanias = calcular_cercanias(leidos["completa"], leidos["anotada"])
    datos = construir_datos(leidos["anotada"], leidos["completa"], leidos["traducidos"], leidos["lexico"], leidos["referencias"],
                            leidos["evidencia"], leidos["culturales"], leidos["gramaticales"], alias, cercanias)
    codigo = construir_a_peticion(datos, VISOR_PLANTILLA)
    if codigo is not None:
        return codigo
    huellas_actuales = revision.huellas(datos)
    generados = archivos_generados(rutas_actuales(), leidos, datos, revisable, huellas_actuales, version, texto_readme)
    sobrantes = sorted(p for carpeta in (DIR_IDIOMAS, DIR_EXPORTES) if carpeta.exists()
                       for p in carpeta.rglob("*") if p.is_file() and p not in generados)
    resumen = resumen_de(leidos)
    comprobar = "--comprobar" in sys.argv
    if comprobar:
        fallos_sqlite = exportes.comprobar_sqlite(datos)
        if fallos_sqlite:
            print("La base SQLite no coincide con los CSV: " + "; ".join(fallos_sqlite), file=sys.stderr)
            return 1
    atencion_revisiones, _, _ = revision.situacion(leidos["revisiones"], huellas_actuales)
    if revision.aviso(atencion_revisiones):  # solo avisa: una revisión huérfana no rompe la generación, pero tampoco debe pasar callada
        print(revision.aviso(atencion_revisiones), file=sys.stderr)
    desfasados = comprobar_o_escribir(CARPETA, generados.items(), comprobar, sobrantes)
    if comprobar:
        if desfasados:
            print(f"No coinciden con los CSV: {', '.join(desfasados)}. "
                  "Ejecuta python3 generar-tabla.py", file=sys.stderr)
            return 1
        print(f"OK: {resumen}; archivos generados al día.")
        return 0

    print(f"Generados README.md, nombres-completos.csv, colores-por-idioma.md y {len(IDIOMAS)} páginas en por-idioma/: {resumen}.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
