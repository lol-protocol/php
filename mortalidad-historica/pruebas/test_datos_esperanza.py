"""Los datos reales de esperanza de vida: edades, calidad, fuentes y décadas."""
from .apoyo import *  # noqa: F401,F403
from .apoyo_esperanza import FilasDeEsperanza


class EsperanzaDeVidaRealTest(FilasDeEsperanza, unittest.TestCase):
    """Sobre los datos reales de esperanza_vida.csv: edades, calidad, fuentes y décadas."""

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
