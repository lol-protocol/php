"""Las consultas de causas y la esperanza a los 5 años."""
from .apoyo import *  # noqa: F401,F403


class ConsultasTest(unittest.TestCase):
    def test_causa_moderna_ignora_tildes_y_mayusculas(self):
        a = consultas.causa_moderna("Apoplejía", "spa")
        b = consultas.causa_moderna("apoplejia", "spa")
        self.assertEqual(a, b)
        self.assertEqual(a[0]["causa_id"], "ictus")
        self.assertEqual(a[0]["confianza"], "alta")
        self.assertIn("I64", a[0]["cie10"])

    def test_causa_moderna_en_otros_alfabetos(self):
        self.assertEqual(consultas.causa_moderna("чахотка", "rus")[0]["causa_id"], "tuberculosis")
        self.assertEqual(consultas.causa_moderna("سل", "ara")[0]["causa_id"], "tuberculosis")
        self.assertEqual(consultas.causa_moderna("天花", "zho")[0]["causa_id"], "viruela")

    def test_el_idioma_importa(self):
        # «croup» está en inglés; «tisis» no está en inglés.
        self.assertTrue(consultas.causa_moderna("croup", "eng"))
        self.assertEqual(consultas.causa_moderna("tisis", "eng"), [])

    def test_termino_desconocido_no_inventa_nada(self):
        self.assertEqual(consultas.causa_moderna("mal de ojo", "spa"), [])

    def test_idioma_invalido(self):
        with self.assertRaises(ValueError):
            consultas.causa_moderna("tisis", "es")

    def test_resultados_de_mas_a_menos_seguro(self):
        for termino in ("consumption", "croup"):
            confianzas = [x["confianza"] for x in consultas.causa_moderna(termino, "eng")]
            self.assertEqual(confianzas, sorted(confianzas, key=("alta", "media", "baja").index))

    def test_cambiar_un_resultado_no_cambia_la_consulta_siguiente(self):
        antes = consultas.causa_moderna("tisis", "spa")
        recibido = consultas.causa_moderna("tisis", "spa")
        recibido[0]["cie10"].append("X")
        recibido[0]["nombre"] = "otro"
        recibido.clear()
        self.assertEqual(consultas.causa_moderna("tisis", "spa"), antes)

    def test_epidemias_en_un_anio_y_una_region(self):
        ids = [e["id"] for e in consultas.epidemias_en(1348, "Europa")]
        self.assertIn("peste_negra", ids)
        self.assertNotIn("gripe_1918", ids)
        self.assertEqual(consultas.epidemias_en(1348, "Oceanía"), [])

    def test_epidemia_de_larga_duracion(self):
        self.assertIn("peste_tercera_pandemia", [e["id"] for e in consultas.epidemias_en(1950, "Asia")])

    def test_region_invalida(self):
        with self.assertRaises(ValueError):
            consultas.epidemias_en(1900, "Atlantida")

    def test_hitos(self):
        self.assertEqual(consultas.hitos_de("CL")[0]["desde"], "1885")
        self.assertEqual(consultas.hitos_de("ZZ"), [])


class EsperanzaA5Test(unittest.TestCase):
    def test_identidad_con_numeros_conocidos(self):
        # e0 = q5*a + (1-q5)*(5+e5). Con q5 = 0,4, a = 1 y e5 = 40: e0 = 0,4 + 0,6*45 = 27,4.
        e5, l5 = preparar_series.esperanza_a_los_5(27.4, 400)
        self.assertAlmostEqual(e5, 40.0, places=9)
        self.assertAlmostEqual(l5, 0.6, places=9)

    def test_sin_mortalidad_infantil_se_reduce_a_e0_menos_5(self):
        e5, l5 = preparar_series.esperanza_a_los_5(80.0, 0)
        self.assertEqual((e5, l5), (75.0, 1.0))

    def test_sobrevivir_a_la_infancia_nunca_acorta_la_vida_esperada(self):
        for e0 in (20, 30, 45, 60, 80):
            for q5 in (0, 5, 50, 200, 400, 600):
                e5, _ = preparar_series.esperanza_a_los_5(e0, q5)
                self.assertGreaterEqual(5 + e5, e0, (e0, q5))

    def test_el_supuesto_de_la_edad_media_pesa_poco(self):
        # Entre 0,5 y 1,5 años, con una mortalidad de 400 por mil, la esperanza a los 5 cambia menos de 0,35.
        bajo = preparar_series.esperanza_a_los_5(30, 400, edad_media=0.5)[0]
        alto = preparar_series.esperanza_a_los_5(30, 400, edad_media=1.5)[0]
        self.assertLess(abs(bajo - alto), 0.7)
        self.assertLess(abs(preparar_series.esperanza_a_los_5(30, 400)[0] - bajo), 0.35)

    def test_mortalidad_fuera_de_rango(self):
        for q5 in (-1, 1000, 1500):
            with self.assertRaises(ValueError):
                preparar_series.esperanza_a_los_5(30, q5)
