"""descargar_fuentes.main: las huellas de lo bajado contra fuentes.sha256, con la descarga simulada."""
import contextlib
import io

from .apoyo import *  # noqa: F401,F403


class MainTest(unittest.TestCase):
    CUERPOS = {"uno.csv": b"1", "dos.csv": b"2"}

    def setUp(self):
        self._tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self._tmp.cleanup)
        self.carpeta = Path(self._tmp.name)
        self.manifiesto = self.carpeta / "fuentes.sha256"
        for parche in (mock.patch.object(descargar_fuentes, "FUENTES", {n: "https://x.invalido/" + n for n in self.CUERPOS}),
                       mock.patch.object(descargar_fuentes, "MANIFIESTO", self.manifiesto),
                       mock.patch.object(descargar_fuentes, "bajar", self.bajar_falso)):
            parche.start()
            self.addCleanup(parche.stop)

    def bajar_falso(self, url, ruta):
        ruta.parent.mkdir(parents=True, exist_ok=True)
        ruta.write_bytes(self.CUERPOS[ruta.name])

    def correr(self, *extra):
        with contextlib.redirect_stdout(io.StringIO()) as salida:
            descargar_fuentes.main(["--destino", str(self.carpeta / "bajadas"), *extra])
        return salida.getvalue()

    def test_escribir_el_manifiesto_y_comprobarlo_despues(self):
        self.assertIn("Escrito fuentes.sha256 con 2 fuentes.", self.correr("--escribir-manifiesto"))
        self.assertEqual(descargar_fuentes.leer_manifiesto(),
                         {n: descargar_fuentes.hashlib.sha256(c).hexdigest() for n, c in self.CUERPOS.items()})
        self.assertIn("Las 2 fuentes coinciden con fuentes.sha256.", self.correr())

    def test_una_fuente_que_cambio_se_nombra_y_detiene_todo(self):
        self.correr("--escribir-manifiesto")
        self.CUERPOS = {**self.CUERPOS, "dos.csv": b"cambiado"}
        with self.assertRaises(SystemExit) as error:
            self.correr()
        self.assertEqual(str(error.exception), "El SHA-256 no coincide con fuentes.sha256 en: dos.csv")

    def test_sin_manifiesto_ninguna_fuente_coincide(self):
        with self.assertRaises(SystemExit) as error:
            self.correr()
        self.assertIn("uno.csv, dos.csv", str(error.exception))
