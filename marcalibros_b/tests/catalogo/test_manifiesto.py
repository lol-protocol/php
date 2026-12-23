"""El manifiesto.tsv: una fila por archivo versionado, con sus columnas completas y al día."""
import subprocess
import sys

from inventario import COLUMNAS, archivos, medidas
from nucleo.rutas import RAIZ

MANIFIESTO = RAIZ / "manifiesto.tsv"


def _filas():
    lineas = MANIFIESTO.read_text(encoding="utf-8").rstrip("\n").split("\n")
    assert lineas[0].split("\t") == list(COLUMNAS)
    return [linea.split("\t") for linea in lineas[1:]]


def test_una_fila_por_archivo_versionado_y_todas_completas():
    filas = _filas()
    assert all(len(f) == len(COLUMNAS) for f in filas)
    assert sorted(f[0] for f in filas) == sorted(set(archivos()) | {"manifiesto.tsv"})
    assert all(f[2] for f in filas), "todo archivo lleva su «que_es»"


def test_el_manifiesto_esta_al_dia():
    r = subprocess.run([sys.executable, str(RAIZ / "generator" / "bin" / "manifiesto_tsv.py"), "--comprobar"],
                       capture_output=True, text=True)
    assert r.returncode == 0, r.stderr


def test_las_lineas_de_codigo_no_cuentan_vacias_ni_comentarios():
    python = '"""Doc\n\nsigue"""\n\nx = 1  # nota\n# solo\ny = 2\n'
    assert medidas.lineas_de_codigo(python, medidas.comentarios_python(python)[1]) == 2
    js = '// cabecera\n/* a\n\n b */\nvar u = "http://x";  // nota\n\nf();\n'
    assert medidas.comentarios_en_bloque(js, medidas.GUION) == (5, 3)
    assert medidas.lineas_de_codigo(js, 3) == 2
    assert medidas.lineas_de_codigo("x = 1", 0) == 1 and medidas.lineas_de_codigo("", 0) == 0
