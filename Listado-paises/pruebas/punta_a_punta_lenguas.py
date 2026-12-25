"""Pruebas de punta a punta de preparar_lenguas.main sobre fuentes sintéticas mínimas."""
import unittest

import preparar_lenguas
from listado.lenguas.recursos import CRAWL, palabras_ud
from listado.tablas.columnas import COLUMNAS_NIVELES, COLUMNAS_POS
from pruebas.ayudas import escribir_serie, por_clave, rutas_temporales


class PrepararLenguasDePuntaAPunta(unittest.TestCase):
    def setUp(self):
        self.rutas = rutas_temporales(self)
        self.d = self.rutas.raiz

        self.ud = self.d / "ud"
        self.ud.mkdir()

    def treebank(self, xml):
        (self.ud / "UD_Aland-Uno.xml").write_text(xml, encoding="utf-8")

    def rastreo(self, *filas):
        escribir_serie(self.d / "cc.csv", filas, ("crawl", "primary_language", "pages", "urls", "%pages/crawl"))

    def preparar(self):
        preparar_lenguas.main(["--ud-stats", str(self.ud), "--ud-codigos", str(self.d / "codes.yaml"),
                               "--masakhapos", str(self.d / "masakha"), "--common-crawl", str(self.d / "cc.csv")], self.rutas)

    def test_mide_los_niveles_y_recalcula_el_ip(self):
        self.treebank("<treebank><size><total><tokens>9</tokens><words>600000</words></total></size></treebank>")
        (self.d / "codes.yaml").write_text("Aland:\n  lcode: al\n  iso3: ala\n", encoding="utf-8")
        masakha = self.d / "masakha" / "blb"
        masakha.mkdir(parents=True)
        (masakha / "train.txt").write_text("palabra NOUN\n" * 20000, encoding="utf-8")
        self.rastreo((CRAWL, "ala", 1, 1, "1.5"), ("CC-VIEJO", "blb", 1, 1, "9"))
        escribir_serie(self.rutas.niveles_lenguas, [("alandés", "ala", "", "", "", ""), ("bolo", "blb", "", "", "", ""),
                                                    ("nada", "zzz", "", "", "", "")], COLUMNAS_NIVELES)
        escribir_serie(self.rutas.paises_pos,
                       [("BB", "bolo; alandés", "3", "", "", "IP por x (mejor recurso listado). Alfabetización baja"),
                        ("AA", "alandés", "4", "", "", "")], COLUMNAS_POS)
        self.preparar()

        lenguas = por_clave(self.rutas.niveles_lenguas, "lengua")
        self.assertEqual((lenguas["alandés"]["palabras_anotadas"], lenguas["alandés"]["nivel"]), ("600000", "5"))
        self.assertEqual(lenguas["alandés"]["paginas_web_pct"], "1.5000")
        self.assertEqual((lenguas["bolo"]["palabras_anotadas"], lenguas["bolo"]["nivel"]), ("20000", "3"))
        self.assertEqual(lenguas["bolo"]["paginas_web_pct"], "")  # solo está en otro rastreo
        self.assertEqual(lenguas["nada"]["nivel"], "1")
        pos = por_clave(self.rutas.paises_pos)
        self.assertEqual((pos["BB"]["indice_pos"], pos["BB"]["indice_pos_local"]), ("5", "3"))
        self.assertEqual(pos["BB"]["comentarios_pos"], "IP por alandés (mejor recurso listado). Alfabetización baja")
        self.assertEqual(pos["AA"]["comentarios_pos"], "")

    def test_preparar_lenguas_explica_lo_que_falta_en_vez_de_fallar_con_un_error_interno(self):
        self.treebank("<treebank></treebank>")
        with self.assertRaisesRegex(SystemExit, "UD_Aland-Uno.xml"):
            palabras_ud(self.ud, {"Aland": "ala"})
        self.treebank("<treebank><total><sentences>3</sentences></total></treebank>")
        with self.assertRaisesRegex(SystemExit, "<words> ni <tokens>"):
            palabras_ud(self.ud, {"Aland": "ala"})

        escribir_serie(self.rutas.niveles_lenguas, [("alandés", "ala", "", "", "", "")], COLUMNAS_NIVELES)
        escribir_serie(self.rutas.paises_pos, [("AA", "alandés; inventada", "3", "", "", "")], COLUMNAS_POS)
        self.rastreo((CRAWL, "ala", 1, 1, "1"))
        self.treebank("<total><words>10</words></total>")
        (self.d / "codes.yaml").write_text("Aland:\n  iso3: ala\n", encoding="utf-8")
        (self.d / "masakha").mkdir()
        with self.assertRaisesRegex(SystemExit, "inventada"):
            self.preparar()
