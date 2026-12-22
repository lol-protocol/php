"""Pruebas de la medición de lenguas y del IP de cada país (listado/lenguas/medicion.py)."""
import unittest

from listado.lenguas.medicion import medir_lenguas, poner_ip


class MedirLenguas(unittest.TestCase):
    def test_suma_palabras_y_treebanks_de_todos_los_codigos_de_la_lengua(self):
        lenguas = [{"lengua": "Tal", "codigos": "aaa bbb"}, {"lengua": "Cual", "codigos": "ccc"}]
        ud = {"aaa": [9_000, 1], "bbb": [2_000, 2]}
        niveles = medir_lenguas(lenguas, ud, {"bbb": 100}, {"aaa": 1.5, "bbb": 0.25})
        self.assertEqual(lenguas[0]["palabras_anotadas"], "11100")
        self.assertEqual(lenguas[0]["treebanks_ud"], "3")
        self.assertEqual(lenguas[0]["paginas_web_pct"], "1.7500")
        self.assertEqual(niveles, {"Tal": 3, "Cual": 1})

    def test_sin_texto_web_la_columna_queda_vacia(self):
        lenguas = [{"lengua": "Tal", "codigos": "aaa"}]
        medir_lenguas(lenguas, {}, {}, {})
        self.assertEqual(lenguas[0]["paginas_web_pct"], "")


class PonerIp(unittest.TestCase):
    def _pais(self, idiomas, comentario=""):
        return {"codigo": "XX", "idioma_principal": idiomas, "comentarios_pos": comentario}

    def test_ip_es_el_mejor_nivel_e_ip_local_el_de_la_primera_lengua(self):
        paises = [self._pais("Local; Otra")]
        poner_ip(paises, {"Local": 2, "Otra": 4})
        self.assertEqual((paises[0]["indice_pos"], paises[0]["indice_pos_local"]), ("4", "2"))
        self.assertTrue(paises[0]["comentarios_pos"].startswith("IP por Otra (mejor recurso listado)."))

    def test_correr_dos_veces_no_repite_el_prefijo(self):
        paises = [self._pais("Local; Otra", "Nota propia.")]
        for _ in range(2):
            poner_ip(paises, {"Local": 2, "Otra": 4})
        self.assertEqual(paises[0]["comentarios_pos"], "IP por Otra (mejor recurso listado). Nota propia.")

    def test_una_lengua_que_no_esta_en_la_tabla_detiene_el_script(self):
        with self.assertRaises(SystemExit) as error:
            poner_ip([self._pais("Desconocida")], {"Local": 2})
        self.assertIn("XX", str(error.exception))
