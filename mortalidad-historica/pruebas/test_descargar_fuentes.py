"""descargar_fuentes.bajar: la descarga, sus reintentos y su rendición, sin red."""
from .apoyo import *  # noqa: F401,F403


class RespuestaFalsa:
    def __init__(self, cuerpo):
        self.cuerpo = cuerpo

    def __enter__(self):
        return self

    def __exit__(self, *args):
        return False

    def read(self):
        return self.cuerpo


class BajarTest(unittest.TestCase):
    def setUp(self):
        self._tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self._tmp.cleanup)
        self.ruta = Path(self._tmp.name) / "sub" / "a.csv"
        parche = mock.patch.object(descargar_fuentes.time, "sleep")
        self.dormir = parche.start()
        self.addCleanup(parche.stop)

    def test_baja_y_crea_la_carpeta(self):
        with mock.patch.object(descargar_fuentes.urllib.request, "urlopen", lambda url, timeout: RespuestaFalsa(b"datos")):
            descargar_fuentes.bajar("https://ejemplo.invalido/a", self.ruta)
        self.assertEqual(self.ruta.read_bytes(), b"datos")

    def test_reintenta_con_espera_creciente_y_al_final_se_rinde(self):
        intentos = []

        def falla(url, timeout):
            intentos.append(url)
            raise OSError("sin red")

        with mock.patch.object(descargar_fuentes.urllib.request, "urlopen", falla):
            with self.assertRaises(SystemExit) as error:
                descargar_fuentes.bajar("https://ejemplo.invalido/a", self.ruta, intentos=3)
        self.assertEqual(len(intentos), 3)
        self.assertEqual([c.args[0] for c in self.dormir.call_args_list], [2, 4])
        self.assertIn("No se pudo bajar https://ejemplo.invalido/a: sin red", str(error.exception))

    def test_un_fallo_pasajero_no_detiene_la_descarga(self):
        respuestas = iter([OSError("corte"), RespuestaFalsa(b"ok")])

        def abrir(url, timeout):
            r = next(respuestas)
            if isinstance(r, Exception):
                raise r
            return r

        with mock.patch.object(descargar_fuentes.urllib.request, "urlopen", abrir):
            descargar_fuentes.bajar("https://ejemplo.invalido/a", self.ruta)
        self.assertEqual(self.ruta.read_bytes(), b"ok")
