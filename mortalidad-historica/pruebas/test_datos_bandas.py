"""Los datos reales de esperanza de vida: bandas, décadas anteriores a 1800 y diferencias por sexo."""
from .apoyo import *  # noqa: F401,F403
from .apoyo_esperanza import FilasDeEsperanza


class EsperanzaDeVidaBandasTest(FilasDeEsperanza, unittest.TestCase):
    """Sobre los datos reales de esperanza_vida.csv: bandas de incertidumbre, antes de 1800 y por sexo."""

    def test_toda_fila_trae_su_banda_y_contiene_a_la_cifra(self):
        for f in self.filas:
            self.assertTrue(f["incertidumbre_baja"] != "" and f["incertidumbre_alta"] != "", f)
            self.assertLessEqual(float(f["incertidumbre_baja"]), float(f["esperanza_restante"]), f)
            self.assertGreaterEqual(float(f["incertidumbre_alta"]), float(f["esperanza_restante"]), f)

    def test_las_bandas_son_mas_anchas_cuanto_mas_atras(self):
        def ancho(codigo, desde):
            f = self.indice[(codigo, str(desde), "T", "0")]
            return float(f["incertidumbre_alta"]) - float(f["incertidumbre_baja"])
        self.assertGreater(ancho("SE", 1800), ancho("SE", 1900))
        self.assertGreater(ancho("SE", 1900), ancho("SE", 1950))
        self.assertAlmostEqual(ancho("SE", 1950), 2 * 0.6, places=1)
        self.assertAlmostEqual(ancho("SE", 1900), 2 * 5.0, places=1)
        self.assertAlmostEqual(ancho("SE", 1800), 2 * 8.0, places=1)
        self.assertAlmostEqual(ancho("GB", 1540), 2 * 10.0, places=1)

    def test_antes_de_1800_cuatro_paises_y_cinco_regiones_y_solo_la_esperanza_al_nacer(self):
        previas = [f for f in self.filas if int(f["desde"]) < 1800]
        self.assertEqual({f["codigo"] for f in previas}, {"GB", "SE", "FI", "DK", "R:África", "R:América", "R:Asia", "R:Europa", "R:Oceanía"})
        for f in previas:
            if f["codigo"].startswith("R:"):
                self.assertEqual(f["desde"], "1770", f)   # el valor previo a la transición, que Riley fija en 1770
        for f in previas:
            self.assertEqual((f["sexo"], f["edad"], f["fuente"], f["calidad"]), ("T", "0", preparar_constantes.FUENTE_RILEY, "C"), f)
            self.assertEqual(int(f["desde"]) % 10, 0, f)
        self.assertEqual(min(int(f["desde"]) for f in previas), 1540)

    def test_mujeres_y_hombres_desde_1950_con_todas_las_edades_modeladas(self):
        for sexo in ("F", "M"):
            edades = {f["edad"] for f in self.filas if f["sexo"] == sexo}
            self.assertEqual(edades, {"0", "5", "15", "30", "45", "60"}, sexo)
            self.assertGreaterEqual(min(int(f["desde"]) for f in self.filas if f["sexo"] == sexo), 1950)

    def test_las_mujeres_viven_mas_que_los_hombres_a_los_15_y_los_60_casi_siempre(self):
        mas, total = 0, 0
        for (codigo, desde, sexo, edad), f in self.indice.items():
            if sexo == "F" and edad in ("15", "60") and (codigo, desde, "M", edad) in self.indice:
                total += 1
                mas += float(f["esperanza_restante"]) >= float(self.indice[(codigo, desde, "M", edad)]["esperanza_restante"])
        self.assertGreater(total, 1000)
        self.assertGreater(mas / total, 0.95)

    def test_esta_al_dia_con_construir_para_un_pais_conocido(self):
        # Cualquier cambio a mano de una fila de edad 5 la desalinearía de su fila de edad 0.
        f0, f5 = self.indice[("SE", "1900", "T", "0")], self.indice[("SE", "1900", "T", "5")]
        self.assertEqual(f5["fuente"], preparar_constantes.FUENTE_E5)
        self.assertEqual(f0["fuente"], preparar_constantes.FUENTE_E0)
