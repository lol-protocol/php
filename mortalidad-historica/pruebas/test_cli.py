"""generar_tabla.main: lo que dice y devuelve según haya errores, salida desactualizada o archivos sobrantes."""
import contextlib
import io

from .apoyo import *  # noqa: F401,F403


class CliTest(unittest.TestCase):
    def setUp(self):
        self._tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self._tmp.cleanup)
        self.carpeta = Path(self._tmp.name)
        self.por_idioma = self.carpeta / "por-idioma"
        self.por_idioma.mkdir()
        self.esperada = {self.por_idioma / "spa.md": "hola\n"}

    def correr(self, argumentos, errores=()):
        """(código, stdout, stderr) de main con los datos, la salida esperada y por-idioma/ simulados."""
        salida, error = io.StringIO(), io.StringIO()
        parches = (mock.patch.object(g, "validar", lambda: (list(errores), {})),
                   mock.patch.object(g, "salida_esperada", lambda datos: self.esperada),
                   mock.patch.object(g, "POR_IDIOMA", self.por_idioma), mock.patch.object(g, "RAIZ", self.carpeta))
        with contextlib.ExitStack() as pila, contextlib.redirect_stdout(salida), contextlib.redirect_stderr(error):
            for parche in parches:
                pila.enter_context(parche)
            codigo = g.main(argumentos)
        return codigo, salida.getvalue(), error.getvalue()

    def test_con_errores_en_los_datos_dice_cuales_y_sale_con_uno(self):
        codigo, salida, error = self.correr([], errores=["paises.csv fila 2: mal"])
        self.assertEqual((codigo, salida), (1, ""))
        self.assertIn("Errores en los datos:\n  - paises.csv fila 2: mal\n", error)
        self.assertFalse((self.por_idioma / "spa.md").exists())

    def test_sin_flag_escribe_la_salida_y_borra_los_sobrantes(self):
        (self.por_idioma / "xxx.md").write_text("sobra", encoding="utf-8")
        codigo, salida, _ = self.correr([])
        self.assertEqual((codigo, salida), (0, "Datos válidos; 1 archivos escritos.\n"))
        self.assertEqual((self.por_idioma / "spa.md").read_text(encoding="utf-8"), "hola\n")
        self.assertFalse((self.por_idioma / "xxx.md").exists())

    def test_comprobar_con_todo_al_dia_no_escribe_nada(self):
        (self.por_idioma / "spa.md").write_text("hola\n", encoding="utf-8")
        codigo, salida, _ = self.correr(["--comprobar"])
        self.assertEqual((codigo, salida), (0, "Datos válidos y salida al día.\n"))

    def test_comprobar_dice_que_esta_desactualizado_y_que_sobra_sin_tocar_nada(self):
        (self.por_idioma / "spa.md").write_text("viejo\n", encoding="utf-8")
        (self.por_idioma / "xxx.md").write_text("sobra", encoding="utf-8")
        codigo, _, error = self.correr(["--comprobar"])
        self.assertEqual(codigo, 1)
        self.assertIn("por-idioma/spa.md no está al día", error)
        self.assertIn("por-idioma/xxx.md sobra: no corresponde a ningún idioma", error)
        self.assertEqual((self.por_idioma / "spa.md").read_text(encoding="utf-8"), "viejo\n")
        self.assertTrue((self.por_idioma / "xxx.md").exists())

    def test_comprobar_un_archivo_que_falta_es_un_problema(self):
        codigo, _, error = self.correr(["--comprobar"])
        self.assertEqual(codigo, 1)
        self.assertIn("spa.md no está al día", error)
