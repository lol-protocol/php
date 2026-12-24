"""Pruebas del catálogo de fuentes (listado/descarga/catalogo.py)."""
import unittest
from pathlib import Path

import preparar_datos
from listado.descarga.catalogo import FIJAS, FUENTES_RETIRADAS, UD_VERSION, fuentes_ud, gapminder, owid
from listado.descarga.pasos import pasos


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

    def test_rehacer_pasa_a_preparar_datos_todas_sus_fuentes_y_todas_se_bajan(self):
        script, *argumentos = pasos(Path("x"))[0]
        self.assertEqual(script, "preparar_datos.py")
        self.assertEqual({a.removeprefix("--") for a in argumentos[::2]}, set(preparar_datos.FUENTES))
        self.assertLessEqual({Path(a).name for a in argumentos[1::2]}, set(FIJAS))
        for fuente in preparar_datos.FUENTES:  # y la cabecera, que es la ayuda, las nombra todas
            self.assertIn(f"--{fuente} ", preparar_datos.__doc__)

    def test_las_fuentes_retiradas_no_se_bajan(self):
        self.assertFalse(set(FUENTES_RETIRADAS) & set(preparar_datos.FUENTES))
        self.assertFalse({archivo for archivo, _ in FUENTES_RETIRADAS.values()} & set(FIJAS))
