"""Pruebas de herramientas/tablas-jpl.py sin red: se arma una página como la de JPL a partir de datos/estatico/modelo.json y se
comprueba que el script la lee de vuelta idéntica, que detecta un cambio y que falla con claridad ante lo que no entiende.

    python3 -I -m unittest discover -s pruebas/herramientas -p 'test_*.py'
"""
import importlib.util
import json
import subprocess
import sys
import tempfile
import unittest
from decimal import Decimal
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent.parent
SCRIPT = RAIZ / "herramientas" / "tablas-jpl.py"
MODELO = json.loads((RAIZ / "datos" / "estatico" / "modelo.json").read_text(encoding="utf-8"))
INGLES = {"mercurio": "Mercury", "venus": "Venus", "tierra_luna": "EM Bary", "marte": "Mars", "jupiter": "Jupiter",
          "saturno": "Saturn", "urano": "Uranus", "neptuno": "Neptune"}

spec = importlib.util.spec_from_file_location("tablas_jpl", SCRIPT)
tablas = importlib.util.module_from_spec(spec)
spec.loader.exec_module(tablas)


def numero(v):
    """Como en la página de JPL: siempre en decimales, nunca en notación científica (repr daría 3.7e-07)."""
    return format(Decimal(repr(v)), "f")


def fila(valores):
    return " ".join(numero(v) for v in valores)


def bloque_elementos(elementos, con_nota):
    lineas = ["               a              e               I                L            long.peri.      long.node.",
              "           au, au/Cy     rad, rad/Cy     deg, deg/Cy      deg, deg/Cy      deg, deg/Cy     deg, deg/Cy",
              "-" * 100]
    for es, en in INGLES.items():
        e = elementos[es]
        lineas.append(f"{en:<9} " + fila([e[k][0] for k in tablas.ELEMENTOS]))
        lineas.append("          " + fila([e[k][1] for k in tablas.ELEMENTOS]))
    lineas.append("-" * 100)
    if con_nota:
        lineas.append("EM Bary = Earth/Moon Barycenter")
    return "\n".join(lineas)


def pagina(modelo=MODELO, sin=()):
    t2b = ["                b             c             s            f", "-" * 60]
    for es in ("jupiter", "saturno", "urano", "neptuno"):
        x = modelo["tabla2"]["terminos_m"][es]
        t2b.append(f"{INGLES[es]:<9} " + fila([x["b"], x["c"], x["s"], x["f"]]))
    secciones = {
        "Table 1": bloque_elementos(modelo["tabla1"]["elementos"], True),
        "Table 2a": bloque_elementos(modelo["tabla2"]["elementos"], True),
        "Table 2b": "\n".join(t2b),
    }
    cuerpo = "".join(f"<h4>{t}</h4>\n<p>texto &nbsp; con entidades</p>\n<pre>\n{b}\n</pre>\n" for t, b in secciones.items() if t not in sin)
    return f"<html><body><h3>Keplerian Elements and Rates</h3>\n{cuerpo}</body></html>"


def correr(html, *args):
    with tempfile.TemporaryDirectory() as d:
        archivo = Path(d) / "pagina.html"
        archivo.write_text(html, encoding="utf-8")
        return subprocess.run([sys.executable, "-I", str(SCRIPT), *args, "--archivo", str(archivo)], capture_output=True, text=True)


class TablasJpl(unittest.TestCase):
    def test_lee_de_vuelta_lo_que_hay_en_el_modelo(self):
        leido = tablas.desde_la_pagina(pagina())
        self.assertEqual(leido["tabla1"], MODELO["tabla1"]["elementos"])
        self.assertEqual(leido["tabla2"], MODELO["tabla2"])

    def test_la_nota_de_pie_no_se_toma_por_una_fila(self):
        self.assertFalse(tablas.es_fila(" = Earth/Moon Barycenter", 6))
        self.assertTrue(tablas.es_fila(" 1.0 -2.5 3 4 5 6", 6))
        self.assertFalse(tablas.es_fila(" 1.0 -2.5 3 4 5", 6))
        self.assertEqual(len(tablas.desde_la_pagina(pagina())["tabla1"]), 8)

    def test_comprobar_sale_con_0_si_coincide(self):
        r = correr(pagina(), "--comprobar")
        self.assertEqual(r.returncode, 0, r.stderr)
        self.assertIn("coinciden", r.stdout)

    def test_comprobar_sale_con_1_si_un_digito_cambia(self):
        for tabla in ("tabla1", "tabla2"):
            m = json.loads(json.dumps(MODELO))
            elementos = m[tabla]["elementos"] if tabla == "tabla2" else m[tabla]["elementos"]
            elementos["marte"]["a"][0] += 1e-8
            r = correr(pagina(m), "--comprobar")
            self.assertEqual(r.returncode, 1, tabla)
            self.assertIn(tabla, r.stderr)

    def test_un_termino_de_la_tabla_2b_distinto_tambien_se_detecta(self):
        m = json.loads(json.dumps(MODELO))
        m["tabla2"]["terminos_m"]["urano"]["f"] += 0.001
        r = correr(pagina(m), "--comprobar")
        self.assertEqual(r.returncode, 1)
        self.assertIn("tabla2", r.stderr)

    def test_falla_con_un_mensaje_claro_si_falta_una_tabla(self):
        r = correr(pagina(sin=("Table 2b",)), "--comprobar")
        self.assertNotEqual(r.returncode, 0)
        self.assertIn("Table 2b", r.stderr)

    def test_falla_si_a_una_fila_le_falta_un_numero(self):
        html = pagina().replace("Venus     ", "Venus  oops ", 1)
        r = correr(html, "--comprobar")
        self.assertNotEqual(r.returncode, 0)

    def test_archivo_sin_ruta_sale_con_2_y_un_mensaje_en_vez_de_un_traceback(self):
        for args in (["--archivo"], ["--comprobar", "--archivo"], ["--archivo", "--comprobar"]):
            r = subprocess.run([sys.executable, "-I", str(SCRIPT), *args], capture_output=True, text=True)
            self.assertEqual(r.returncode, 2, args)
            self.assertIn("--archivo necesita la ruta", r.stderr)
            self.assertNotIn("Traceback", r.stderr)

    def test_argumento_desconocido_sale_con_2_sin_tocar_el_modelo(self):
        antes = (RAIZ / "datos" / "estatico" / "modelo.json").read_bytes()
        r = subprocess.run([sys.executable, "-I", str(SCRIPT), "--comprobr"], capture_output=True, text=True)
        self.assertEqual(r.returncode, 2)
        self.assertIn("Argumento desconocido", r.stderr)
        self.assertEqual((RAIZ / "datos" / "estatico" / "modelo.json").read_bytes(), antes)


if __name__ == "__main__":
    unittest.main()
