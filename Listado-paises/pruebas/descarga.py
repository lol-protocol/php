"""Pruebas de la descarga de fuentes (listado/descarga/): bajar, SHA-256 y comparación con el manifiesto."""
import unittest
from unittest import mock

from listado.descarga import manifiesto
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
        self.assertIn("uno.txt", str(error.exception))
