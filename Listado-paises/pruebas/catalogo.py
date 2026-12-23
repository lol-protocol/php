"""Pruebas del catálogo de fuentes (listado/descarga/catalogo.py)."""
import unittest

from listado.descarga.catalogo import FIJAS, UD_VERSION, fuentes_ud, gapminder, owid


class Catalogo(unittest.TestCase):
    def test_las_urls_fijadas_son_https_y_no_apuntan_a_una_rama_movil(self):
        for nombre, url in FIJAS.items():
            self.assertTrue(url.startswith("https://"), nombre)
            self.assertNotIn("/main/", url, nombre)
            self.assertNotIn("/master/", url, nombre)

    def test_owid_y_gapminder_arman_la_url_con_el_nombre_escapado(self):
        self.assertTrue(owid("Un grafico").endswith("/Un%20grafico/Un%20grafico.csv"))
        self.assertEqual(gapminder("https://x", "ind", "geo"), "https://x/ddf--datapoints--ind--by--geo--time.csv")

    def test_los_treebanks_de_ud_salen_de_la_version_fijada(self):
        fuentes = fuentes_ud(["UD_Spanish-AnCora"])
        self.assertEqual(list(fuentes), ["ud-stats/UD_Spanish-AnCora.xml"])
        self.assertTrue(next(iter(fuentes.values())).endswith(f"/UD_Spanish-AnCora/r{UD_VERSION}/stats.xml"))
