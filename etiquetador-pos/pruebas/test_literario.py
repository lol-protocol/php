import io
import unittest
from contextlib import redirect_stderr, redirect_stdout

import evaluar_literario
from etiquetador.etiquetador import UPOS


class Oro(unittest.TestCase):
    def test_archivos_bien_formados(self):
        for nombre, _ in evaluar_literario.CONJUNTOS:
            oraciones = evaluar_literario.leer_oro(evaluar_literario.ORO / f"{nombre}.conllu")
            self.assertTrue(oraciones)
            ids = [o["id"] for o in oraciones]
            self.assertEqual(len(ids), len(set(ids)))
            for o in oraciones:
                self.assertIn(o["parte"], {"ajuste", "prueba"}, o["id"])
                self.assertTrue(o["fuente"], o["id"])
                self.assertTrue(o["palabras"], o["id"])
                for forma, upos in o["palabras"]:
                    self.assertTrue(forma.strip(), o["id"])
                    self.assertIn(upos, UPOS, o["id"])

    def test_informe_al_dia_y_sobre_el_minimo(self):
        """evaluacion-literario.md es el que sale del modelo guardado, y no baja de MINIMOS."""
        salida = io.StringIO()
        with redirect_stdout(salida), redirect_stderr(salida):
            codigo = evaluar_literario.main(["--comprobar", "--minimo", "0"])
        self.assertEqual(codigo, 0, salida.getvalue())
        resultados = {
            n: evaluar_literario.medir(evaluar_literario.Etiquetador.cargar(),
                                       evaluar_literario.leer_oro(evaluar_literario.ORO / f"{n}.conllu"))
            for n, _ in evaluar_literario.CONJUNTOS
        }
        for nombre, minimo in evaluar_literario.MINIMOS.items():
            bien, total = resultados[nombre]["partes"]["prueba"]
            self.assertGreaterEqual(100 * bien / total, minimo, nombre)


class OtrosIdiomas(unittest.TestCase):
    """Francés y alemán: oro/<idioma>-literario.conllu, sin red (inglés y portugués van en el workflow)."""

    def test_archivos_bien_formados(self):
        for codigo in ("fra", "deu"):
            oraciones = evaluar_literario.leer_oro(evaluar_literario.ORO / f"{codigo}-literario.conllu")
            self.assertGreaterEqual(len(oraciones), 100)
            self.assertEqual(len({o["id"] for o in oraciones}), len(oraciones))
            for o in oraciones:
                self.assertTrue(o["id"].startswith(f"{codigo}-lit-"), o["id"])
                self.assertIn(o["parte"], {"ajuste", "prueba"}, o["id"])
                self.assertIn("Proyecto Gutenberg", o["fuente"], o["id"])
                for forma, upos in o["palabras"]:
                    self.assertTrue(forma.strip(), o["id"])
                    self.assertIn(upos, UPOS, o["id"])

    def test_informe_al_dia_y_sobre_el_minimo(self):
        for codigo in ("fra", "deu"):
            salida = io.StringIO()
            with redirect_stdout(salida), redirect_stderr(salida):
                resultado = evaluar_literario.main(
                    ["--idioma", codigo, "--comprobar", "--minimo", str(evaluar_literario.MINIMOS_OTROS[codigo])])
            self.assertEqual(resultado, 0, salida.getvalue())

    def test_ingles_y_portugues_piden_el_corpus(self):
        with self.assertRaises(SystemExit):
            evaluar_literario.main(["--idioma", "eng"])


if __name__ == "__main__":
    unittest.main()
