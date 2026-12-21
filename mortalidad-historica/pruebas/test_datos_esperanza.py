"""Los datos reales de esperanza de vida."""
from .apoyo import *  # noqa: F401,F403


class EsperanzaDeVidaRealTest(unittest.TestCase):
    """Sobre los datos reales de esperanza_vida.csv."""

    @classmethod
    def setUpClass(cls):
        cls.filas = comun.filas_csv("esperanza_vida")
        cls.indice = {(f["codigo"], f["desde"], f["sexo"], f["edad"]): f for f in cls.filas}

    def test_hay_datos(self):
        self.assertGreater(len(self.filas), 5000)
        self.assertGreater(len({f["codigo"] for f in self.filas}), 150)

    def test_solo_las_edades_que_hay(self):
        self.assertEqual({f["edad"] for f in self.filas}, {"0", "5", "15", "30", "45", "60"})
        # Antes de 1800 solo hay la esperanza al nacer, de los pocos países con datos (ver test_antes_de_1800).
        self.assertEqual({f["edad"] for f in self.filas if int(f["desde"]) < 1800}, {"0"})

    def test_calidad_c_antes_de_1950_y_siempre_para_lo_modelado(self):
        for f in self.filas:
            modelada = f["fuente"] in (preparar_constantes.FUENTE_MODELO, preparar_constantes.FUENTE_MODELO_SEXO, preparar_constantes.FUENTE_RILEY)
            self.assertEqual(f["calidad"], "C" if modelada or int(f["desde"]) < 1950 else "B", f)

    def test_las_edades_modeladas_son_las_que_se_dicen(self):
        modeladas = {f["edad"] for f in self.filas if f["fuente"] == preparar_constantes.FUENTE_MODELO}
        self.assertEqual(modeladas, {str(e) for e in preparar_constantes.EDADES_DEL_MODELO})
        for f in self.filas:
            if f["fuente"] == preparar_constantes.FUENTE_MODELO:
                self.assertEqual(f["sexo"], "T")
                self.assertTrue(0 < float(f["supervivencia_hasta_edad"]) < 1, f)
            if f["fuente"] == preparar_constantes.FUENTE_MODELO_SEXO:
                self.assertIn(f["sexo"], ("F", "M"))
                self.assertGreaterEqual(int(f["desde"]), 1950)
                # A los 5 años no se guarda la supervivencia: sería la de ambos sexos, no la de este.
                self.assertEqual(f["supervivencia_hasta_edad"] == "", f["edad"] == "5", f)

    def test_la_edad_esperada_de_muerte_no_baja_con_la_edad(self):
        # Quien llega a una edad mayor muere, en promedio, a una edad igual o mayor: x + e(x) no decrece. Entre la
        # edad 5 (derivada) y la 15 (modelada) hay una tolerancia por venir de dos métodos.
        for (codigo, desde, sexo, edad), f in self.indice.items():
            if edad == "15":
                f5 = self.indice[(codigo, desde, sexo, "5")]
                self.assertGreaterEqual(15 + float(f["esperanza_restante"]), 5 + float(f5["esperanza_restante"]) - 0.25, f)
                if f5["supervivencia_hasta_edad"]:
                    self.assertLess(float(f["supervivencia_hasta_edad"]), float(f5["supervivencia_hasta_edad"]) + 1e-9, f)
        for codigo, desde, sexo in {(c, d, s) for (c, d, s, e) in self.indice if e == "15"}:
            previo = None
            for edad in ("15", "30", "45", "60"):
                f = self.indice[(codigo, desde, sexo, edad)]
                actual = (int(edad) + float(f["esperanza_restante"]), float(f["supervivencia_hasta_edad"]))
                if previo is not None:
                    self.assertGreaterEqual(actual[0], previo[0] - 0.06, (codigo, desde, edad))
                    # Con tres decimales, dos edades seguidas con mortalidad casi nula pueden quedar iguales.
                    self.assertLessEqual(actual[1], previo[1], (codigo, desde, edad))
                previo = actual

    def test_toda_fila_de_edad_5_tiene_su_fila_de_edad_0_y_cuadra(self):
        for (codigo, desde, sexo, edad), f in self.indice.items():
            if edad == "5" and sexo == "T":
                e0 = float(self.indice[(codigo, desde, "T", "0")]["esperanza_restante"])
                self.assertGreaterEqual(float(f["esperanza_restante"]) + 5, e0 - 0.06, f)
                self.assertTrue(0 < float(f["supervivencia_hasta_edad"]) < 1, f)

    def test_los_valores_son_plausibles(self):
        for f in self.filas:
            if f["edad"] == "0":
                self.assertTrue(15 <= float(f["esperanza_restante"]) <= 90, f)

    def test_los_periodos_son_decadas_completas(self):
        for f in self.filas:
            self.assertEqual(int(f["hasta"]) - int(f["desde"]), 9, f)
            self.assertEqual(int(f["desde"]) % 10, 0, f)

    def test_cada_fila_dice_su_fuente_con_un_identificador_conocido(self):
        self.assertEqual({f["fuente"] for f in self.filas},
                         {preparar_constantes.FUENTE_E0, preparar_constantes.FUENTE_E5, preparar_constantes.FUENTE_SEXO, preparar_constantes.FUENTE_MODELO, preparar_constantes.FUENTE_MODELO_SEXO, preparar_constantes.FUENTE_RILEY})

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
