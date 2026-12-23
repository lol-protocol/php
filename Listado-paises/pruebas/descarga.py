"""Pruebas de la descarga de fuentes (listado/descarga/): bajar, SHA-256 y comparación con el manifiesto."""
import http.server
import threading
import unittest
from unittest import mock

from listado.descarga import manifiesto
from listado.descarga.catalogo import SIN_HASH
from listado.descarga.red import bajar
from pruebas.ayudas import rutas_temporales


class Descarga(unittest.TestCase):
    def setUp(self):
        self.rutas = rutas_temporales(self)
        self.carpeta = self.rutas.raiz

    def test_baja_un_archivo_y_no_deja_el_parcial(self):
        origen = self.carpeta / "origen.txt"
        origen.write_text("hola", encoding="utf-8")
        destino = self.carpeta / "sub" / "copia.txt"
        bajar(origen.as_uri(), destino)
        self.assertEqual(destino.read_text(encoding="utf-8"), "hola")
        self.assertEqual([p.name for p in destino.parent.iterdir()], ["copia.txt"])

    def test_una_descarga_que_falla_explica_cual_y_no_crea_el_archivo(self):
        destino = self.carpeta / "nada.txt"
        with self.assertRaises(SystemExit) as error:
            bajar((self.carpeta / "no-existe.txt").as_uri(), destino, intentos=1)
        self.assertIn("no-existe.txt", str(error.exception))
        self.assertFalse(destino.exists())

    def test_sumas_de_usa_rutas_relativas_y_el_manifiesto_las_compara(self):
        (self.carpeta / "a").mkdir()
        (self.carpeta / "a" / "uno.txt").write_text("uno", encoding="utf-8")
        sumas = manifiesto.sumas_de(self.carpeta / "a")
        self.assertEqual(list(sumas), ["uno.txt"])
        archivo = self.carpeta / "manifiesto.sha256"
        with mock.patch.object(manifiesto, "MANIFIESTO", archivo):
            manifiesto.escribir(sumas)
            manifiesto.comprobar(sumas)  # coincide: no falla
            with self.assertRaises(SystemExit) as error:
                manifiesto.comprobar({"uno.txt": "0" * 64})
            with self.assertRaises(SystemExit) as sobra:
                manifiesto.comprobar({**sumas, "viejo.xml": "0" * 64})
        self.assertIn("uno.txt", str(error.exception))
        self.assertIn("viejo.xml", str(sobra.exception))

    def test_un_archivo_que_quedo_de_otra_version_detiene_tambien_al_escribir_el_manifiesto(self):
        manifiesto.sin_sobrantes({"uno.txt": "x"}, {"uno.txt": "url", "natalidad-bm.json": "url"})
        with self.assertRaises(SystemExit) as error:
            manifiesto.sin_sobrantes({"uno.txt": "x", "ud-stats/viejo.xml": "x"}, {"uno.txt": "url"})
        self.assertIn("viejo.xml", str(error.exception))

    def test_los_archivos_sin_hash_no_entran_en_las_sumas(self):
        self.assertEqual(SIN_HASH, {"natalidad-bm.json"})
        (self.carpeta / "natalidad-bm.json").write_text("[]", encoding="utf-8")
        (self.carpeta / "otro.csv").write_text("x", encoding="utf-8")
        self.assertEqual(list(manifiesto.sumas_de(self.carpeta)), ["otro.csv"])


class _Respuesta(http.server.BaseHTTPRequestHandler):
    """Un servidor mínimo que responde siempre con el código de la clase; con 200, corta la descarga."""
    codigo = 404
    pedidos = 0

    def do_GET(self):
        type(self).pedidos += 1
        self.send_response(type(self).codigo)
        if type(self).codigo == 200:  # promete 100 bytes y manda 1: una descarga cortada
            self.send_header("Content-Length", "100")
        self.end_headers()
        self.wfile.write(b"x")

    def log_message(self, *args):
        pass


class Reintentos(unittest.TestCase):
    def _servidor(self, codigo):
        manejador = type("M", (_Respuesta,), {"codigo": codigo, "pedidos": 0})
        servidor = http.server.HTTPServer(("127.0.0.1", 0), manejador)
        hilo = threading.Thread(target=servidor.serve_forever, daemon=True)
        hilo.start()
        self.addCleanup(servidor.server_close)
        self.addCleanup(servidor.shutdown)
        return manejador, f"http://127.0.0.1:{servidor.server_port}/x"

    def test_un_404_no_se_reintenta_y_un_503_o_un_corte_si(self):
        carpeta = rutas_temporales(self).raiz
        with mock.patch("listado.descarga.red.time.sleep") as dormir:
            for codigo, pedidos in ((404, 1), (503, 3), (200, 3)):
                manejador, url = self._servidor(codigo)
                with self.assertRaises(SystemExit):
                    bajar(url, carpeta / "a.txt", intentos=3)
                self.assertEqual(manejador.pedidos, pedidos, codigo)
        self.assertEqual(dormir.call_count, 4)  # dos reintentos del 503 y dos del corte
