"""Las opciones que comparten los scripts, y guardar o comprobar un informe."""
import argparse
import io
import tempfile
import unittest
from contextlib import redirect_stderr, redirect_stdout
from pathlib import Path

from etiquetador.linea_de_comandos import agregar_idioma, agregar_informe, entregar_informe


class LineaDeComandos(unittest.TestCase):
    def setUp(self):
        self.ap = argparse.ArgumentParser()
        agregar_idioma(self.ap)
        agregar_informe(self.ap)
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.ruta = Path(tmp.name) / "informe.md"

    def entregar(self, texto, *opciones):
        """(código de salida, lo que imprime) de entregar el informe con esas opciones."""
        salida = io.StringIO()
        with redirect_stdout(salida), redirect_stderr(salida):
            codigo = entregar_informe(self.ruta, texto, self.ap.parse_args(opciones), "la orden")
        return codigo, salida.getvalue()

    def test_escribir_y_comprobar(self):
        self.assertEqual(self.entregar("a\n", "--comprobar")[0], 1)   # todavía no existe
        self.assertEqual(self.entregar("a\n", "--escribir"), (0, "Escrito informe.md.\n"))
        self.assertEqual(self.entregar("a\n", "--comprobar"), (0, "informe.md al día.\n"))
        codigo, mensaje = self.entregar("b\n", "--comprobar")
        self.assertEqual(codigo, 1)
        self.assertIn("la orden", mensaje)

    def test_sin_opciones_imprime_y_no_escribe(self):
        self.assertEqual(self.entregar("a\n"), (0, "a\n"))
        self.assertFalse(self.ruta.exists())

    def test_escribir_y_comprobar_se_excluyen(self):
        with redirect_stderr(io.StringIO()), self.assertRaises(SystemExit):
            self.ap.parse_args(["--escribir", "--comprobar"])

    def test_idioma(self):
        self.assertEqual(self.ap.parse_args([]).idioma, "spa")
        with redirect_stderr(io.StringIO()), self.assertRaises(SystemExit):
            self.ap.parse_args(["--idioma", "es"])


if __name__ == "__main__":
    unittest.main()
