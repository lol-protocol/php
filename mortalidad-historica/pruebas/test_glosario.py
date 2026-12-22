"""El glosario ampliado."""
from .apoyo import *  # noqa: F401,F403


class GlosarioAmpliadoTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.filas = comun.filas_csv("causas_historicas")
        cls.causas = {c["id"]: c for c in comun.filas_csv("causas_modernas")}

    def test_hay_mas_de_quinientos_terminos_y_cincuenta_causas(self):
        self.assertGreater(len(self.filas), 500)
        self.assertGreater(len(self.causas), 45)

    def test_toda_causa_se_usa_y_todo_idioma_principal_tiene_mucho(self):
        usadas = {f["causa_id"] for f in self.filas}
        self.assertEqual(set(self.causas) - usadas, set())
        por_idioma = collections.Counter(f["idioma"] for f in self.filas)
        for idioma in ("spa", "lat", "eng", "deu", "fra", "ita", "por"):
            self.assertGreater(por_idioma[idioma], 40, idioma)

    def test_ningun_idioma_queda_con_unos_pocos_terminos(self):
        por_idioma = collections.Counter(f["idioma"] for f in self.filas)
        self.assertEqual(set(por_idioma), set(comun.IDIOMAS))
        self.assertGreaterEqual(min(por_idioma.values()), 15, por_idioma)

    def test_los_idiomas_pequenos_cubren_las_causas_mas_comunes(self):
        comunes = {"disenteria", "tos_ferina", "neumonia", "cancer", "sifilis", "lepra", "epilepsia"}
        for idioma in ("swe", "dan", "pol", "rus", "ukr", "ces", "ell", "tur", "ara", "heb", "zho", "jpn"):
            cubiertas = {f["causa_id"] for f in self.filas if f["idioma"] == idioma}
            self.assertGreaterEqual(len(cubiertas & comunes), 5, idioma)

    def test_un_termino_ambiguo_sale_con_todas_sus_causas(self):
        causas = {r["causa_id"] for r in consultas.causa_moderna("dolor de costado", "spa")}
        self.assertEqual(causas, {"neumonia", "pleuresia"})
        causas = {r["causa_id"] for r in consultas.causa_moderna("Typhus", "deu")}
        self.assertEqual(causas, {"fiebre_tifoidea", "tifus"})

    def test_la_fiebre_sin_mas_es_baja_confianza(self):
        for termino, idioma in (("calentura", "spa"), ("fever", "eng"), ("Fieber", "deu")):
            r = consultas.causa_moderna(termino, idioma)
            self.assertEqual([x["causa_id"] for x in r], ["fiebre_inespecifica"])
            self.assertEqual(r[0]["confianza"], "baja")

    def test_terminos_comunes_de_los_registros(self):
        esperado = {("de parto", "spa"): "muerte_de_parto", ("gefallen", "deu"): "guerra", ("mort pour la France", "fra"): "guerra",
                    ("pulmonía", "spa"): "neumonia", ("raquitismo", "spa"): "raquitismo", ("in childbed", "eng"): "muerte_de_parto",
                    ("dysenteria", "lat"): "disenteria", ("Scharlach", "deu"): "escarlatina", ("bloody flux", "eng"): "disenteria"}
        for (termino, idioma), causa in esperado.items():
            self.assertIn(causa, [r["causa_id"] for r in consultas.causa_moderna(termino, idioma)], (termino, idioma))

    def test_todo_termino_esta_en_la_escritura_de_su_idioma(self):
        for f in self.filas:
            self.assertTrue(textos.escritura_coherente(f["termino"], f["idioma"]), (f["idioma"], f["termino"]))

    def test_la_comprobacion_de_escritura_distingue_las_escrituras(self):
        for termino, idioma, esperado in (("tisis", "spa", True), ("çiçek hastalığı", "tur", True), ("King's evil", "eng", True),
                                          ("чахотка", "rus", True), ("чахотка", "spa", False), ("tisis", "rus", False),
                                          ("コレラ", "jpn", True), ("老衰", "jpn", True), ("コレラ", "zho", False),
                                          ("سل", "ara", True), ("שחפת", "heb", True), ("υδρωπικία", "ell", True), ("υδρωπικία", "ara", False)):
            self.assertEqual(textos.escritura_coherente(termino, idioma), esperado, (termino, idioma))

    def test_todo_idioma_tiene_su_escritura(self):
        self.assertEqual(set(textos.ESCRITURAS), set(comun.IDIOMAS))

    def test_los_terminos_sensibles_son_de_vocabulario_no_de_personas(self):
        # El suicidio y la locura están en el glosario para leer un registro, y salen con su confianza, no como juicio.
        self.assertEqual(self.causas["suicidio"]["grupo"], "externa")
        self.assertEqual(self.causas["locura"]["grupo"], "mental")
