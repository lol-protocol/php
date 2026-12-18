"""Las consultas de consultas*.py y el perfil del modelo."""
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


class ConsultasEpidemiasYLondresTest(unittest.TestCase):
    def ids(self, *args, **kwargs):
        return [e["id"] for e in consultas.epidemias_en(*args, **kwargs)]

    def test_region_de(self):
        self.assertEqual(consultas.region_de("CL"), "América")
        self.assertEqual(consultas.region_de("IT"), "Europa")
        self.assertIsNone(consultas.region_de("ZZ"))

    def test_por_pais_una_epidemia_regional_alcanza_a_los_de_su_region(self):
        self.assertIn("peste_negra", self.ids(1348, pais="IT"))
        self.assertNotIn("peste_negra", self.ids(1348, pais="CL"))

    def test_por_pais_una_epidemia_con_paises_solo_alcanza_a_esos(self):
        self.assertIn("colera_chile_1886", self.ids(1887, pais="CL"))
        self.assertNotIn("colera_chile_1886", self.ids(1887, pais="AR"))
        self.assertIn("sudor_ingles", self.ids(1528, pais="GB"))
        self.assertNotIn("sudor_ingles", self.ids(1528, pais="FR"))

    def test_region_y_pais_a_la_vez(self):
        # Los dos filtros se cumplen a la vez: la peste negra es de Europa, pero Chile no.
        self.assertEqual(self.ids(1348, region="Europa", pais="CL"), [])
        self.assertIn("peste_negra", self.ids(1348, region="Europa", pais="IT"))
        # La quinta pandemia de cólera cubre Europa y América, así que sale con Chile y con Europa.
        self.assertIn("colera_quinta_pandemia", self.ids(1887, region="Europa", pais="CL"))

    def test_pais_invalido(self):
        with self.assertRaises(ValueError):
            consultas.epidemias_en(1900, pais="ZZ")

    def test_los_resultados_traen_los_paises_como_lista(self):
        e = next(e for e in consultas.epidemias_en(1847, pais="IE") if e["id"] == "tifus_irlanda_1846")
        self.assertEqual(e["paises"], ["IE", "GB"])

    def test_muertes_londres(self):
        self.assertEqual(consultas.muertes_londres(1665), {"totales": 97306, "viruela": 655})
        self.assertIsNone(consultas.muertes_londres(1640))  # hueco de la serie
        self.assertIsNone(consultas.muertes_londres(1900 + 3))

    def test_exceso_de_muertes_en_la_peste(self):
        self.assertGreater(consultas.exceso_de_muertes_londres(1665), 4)
        self.assertLess(consultas.exceso_de_muertes_londres(1666), 1)
        self.assertAlmostEqual(consultas.exceso_de_muertes_londres(1800), 1.0, delta=0.4)

    def test_tasas_de_inglaterra(self):
        self.assertEqual(consultas.tasas_inglaterra(1541), {"natalidad": 39.84, "mortalidad": 29.41})
        self.assertIsNone(consultas.tasas_inglaterra(1542))  # hasta 1861 solo hay un punto cada cinco años
        self.assertIsNotNone(consultas.tasas_inglaterra(1900))
        self.assertIsNone(consultas.tasas_inglaterra(1500))

    def test_la_serie_de_inglaterra_es_la_de_1541_a_2015_y_quinquenal_hasta_1861(self):
        anios = [a for a, _n, _m in consultas._tasas_de_inglaterra()]
        self.assertEqual((anios[0], anios[-1]), (1541, 2015))
        self.assertEqual(anios, sorted(set(anios)))
        self.assertTrue(all(b - a == 5 for a, b in zip(anios, anios[1:]) if b <= 1861))

    def test_exceso_de_mortalidad_en_inglaterra(self):
        self.assertIsNone(consultas.exceso_de_mortalidad_inglaterra(1541))  # extremo: sin vecinos de un lado
        self.assertIsNone(consultas.exceso_de_mortalidad_inglaterra(1542))
        # Los quinquenios de 1556 (gripe de 1557-59) y 1561 y el de 1681 sobresalen; 1900 no.
        for anio in (1556, 1561, 1681, 1918):
            self.assertGreater(consultas.exceso_de_mortalidad_inglaterra(anio), 1.15, anio)
        self.assertLess(consultas.exceso_de_mortalidad_inglaterra(1900), 1.1)

    def test_la_peste_de_londres_de_1665_no_se_nota_en_la_tasa_nacional(self):
        # El README lo cita: lo local no es lo nacional. Si cambian los datos, hay que cambiar el texto.
        self.assertLess(consultas.exceso_de_mortalidad_inglaterra(1661), 1.0)
        self.assertGreater(consultas.exceso_de_mortalidad_inglaterra(1561), 1.25)
        self.assertNotIn(1661, [a["anio"] for a in consultas.anios_de_mortalidad_anormal_inglaterra()])

    def test_anios_de_mortalidad_anormal_en_inglaterra(self):
        anormales = consultas.anios_de_mortalidad_anormal_inglaterra()
        anios = [a["anio"] for a in anormales]
        self.assertEqual(anios, sorted(anios))
        self.assertIn(1561, anios)
        self.assertIn(1918, anios)
        self.assertTrue(all(a["exceso"] >= 1.15 for a in anormales))
        mas_estricto = [a["anio"] for a in consultas.anios_de_mortalidad_anormal_inglaterra(1.2)]
        self.assertTrue(set(mas_estricto) < set(anios))
        self.assertEqual(consultas.anios_de_mortalidad_anormal_inglaterra(99), [])

    def test_exceso_de_inglaterra_con_una_serie_conocida(self):
        serie = ((1, 0, 10.0), (2, 0, 10.0), (3, 0, 30.0), (4, 0, 10.0), (5, 0, 10.0))
        with mock.patch.object(consultas_londres, "_tasas_de_inglaterra", lambda: serie):
            self.assertEqual(consultas.exceso_de_mortalidad_inglaterra(3), 3.0)
            self.assertIsNone(consultas.exceso_de_mortalidad_inglaterra(2))  # solo 3 vecinos con dato

    def test_exceso_con_una_serie_conocida(self):
        # Vecinos 100, 100, 100, 100 y el año a medir con 300: la mediana es 100 y el exceso, 3.
        serie = {a: (100, 0) for a in range(1, 6)} | {6: (300, 0)}
        with mock.patch.object(consultas_londres, "_muertes_de_londres", lambda: serie):
            self.assertEqual(consultas.exceso_de_muertes_londres(6), 3.0)

    def test_exceso_con_menos_de_cuatro_vecinos_o_sin_el_anio_es_none(self):
        serie = {1: (100, 0), 2: (100, 0), 3: (300, 0), 4: (100, 0)}
        with mock.patch.object(consultas_londres, "_muertes_de_londres", lambda: serie):
            self.assertIsNone(consultas.exceso_de_muertes_londres(3))   # solo 3 vecinos
            self.assertIsNone(consultas.exceso_de_muertes_londres(99))  # el año no está


class ConsultasEsperanzaTest(unittest.TestCase):
    def test_cualquier_anio_de_la_decada_da_lo_mismo(self):
        self.assertEqual(consultas.esperanza_restante("SE", 1900), consultas.esperanza_restante("SE", 1909))
        self.assertNotEqual(consultas.esperanza_restante("SE", 1899), consultas.esperanza_restante("SE", 1900))

    def test_a_los_5_queda_mas_que_al_nacer_menos_5(self):
        e0 = consultas.esperanza_restante("CL", 1895, 0)
        e5 = consultas.esperanza_restante("CL", 1895, 5)
        self.assertGreater(e5 + 5, e0)

    def test_supervivencia(self):
        s = consultas.supervivencia("CL", 1895)
        self.assertTrue(0 < s < 1)
        self.assertEqual(consultas.supervivencia("CL", 1895, 0), None)  # al nacer no se guarda

    def test_por_sexo(self):
        mujeres = consultas.esperanza_restante("ES", 1985, 0, "F")
        hombres = consultas.esperanza_restante("ES", 1985, 0, "M")
        self.assertGreater(mujeres, hombres)

    def test_sin_dato_devuelve_none_no_inventa(self):
        self.assertIsNone(consultas.esperanza_restante("XX", 1900))       # país sin serie
        self.assertIsNone(consultas.esperanza_restante("CL", 1799))       # antes de 1800
        self.assertIsNone(consultas.esperanza_restante("CL", 2010))       # después de 2009
        self.assertIsNone(consultas.esperanza_restante("CL", 1900, 20))   # edad que no está
        self.assertIsNone(consultas.esperanza_restante("CL", 1900, 5, "F"))  # 5 años solo para ambos sexos
        self.assertIsNone(consultas.esperanza_restante("CL", 1900, 0, "F"))  # por sexo desde 1950

    def test_sexo_invalido(self):
        with self.assertRaises(ValueError):
            consultas.esperanza_restante("CL", 1900, 0, "X")
        with self.assertRaises(ValueError):
            consultas.banda_esperanza("CL", 1900, 0, "X")

    def test_banda_contiene_a_la_cifra(self):
        for codigo, anio, edad, sexo in (("SE", 1805, 0, "T"), ("SE", 1805, 15, "T"), ("SE", 1955, 60, "F"),
                                         ("GB", 1545, 0, "T"), ("JP", 1985, 5, "M")):
            bajo, alto = consultas.banda_esperanza(codigo, anio, edad, sexo)
            self.assertLessEqual(bajo, consultas.esperanza_restante(codigo, anio, edad, sexo))
            self.assertGreaterEqual(alto, consultas.esperanza_restante(codigo, anio, edad, sexo))

    def test_la_banda_es_mas_ancha_antes_de_1950(self):
        ancho = lambda anio: -(lambda b: b[0] - b[1])(consultas.banda_esperanza("SE", anio))
        self.assertGreater(ancho(1805), ancho(1905))
        self.assertGreater(ancho(1905), ancho(1955))

    def test_banda_sin_dato_es_none(self):
        self.assertIsNone(consultas.banda_esperanza("XX", 1900))
        self.assertIsNone(consultas.banda_esperanza("SE", 1805, 20))

    def test_reino_unido_antes_de_1800(self):
        self.assertAlmostEqual(consultas.esperanza_restante("GB", 1545), 36.4, places=1)
        self.assertIsNone(consultas.esperanza_restante("GB", 1545, 5))   # antes de 1800 solo al nacer
        self.assertIsNone(consultas.esperanza_restante("ES", 1545))      # España no tiene serie tan atrás

    def test_mujeres_y_hombres_a_los_15_desde_1950(self):
        self.assertIsNotNone(consultas.esperanza_restante("SE", 1955, 15, "F"))
        self.assertGreater(consultas.esperanza_restante("SE", 1955, 15, "F"), consultas.esperanza_restante("SE", 1955, 15, "M"))
        self.assertIsNone(consultas.esperanza_restante("SE", 1905, 15, "F"))


class PerfilDelModeloTest(unittest.TestCase):
    def test_interpolacion_y_su_inversa(self):
        l, _ = modelo.perfil(100.0, 55.0)
        for edad in (0, 0.5, 1, 3, 5, 17, 42.5, 80, 110):
            s = modelo.supervivencia_en(l, edad)
            if 0 < s <= 1 and edad < 100:
                self.assertAlmostEqual(modelo.edad_de_supervivencia(l, s), edad, places=6, msg=edad)

    def test_limites(self):
        l, _ = modelo.perfil(100.0, 55.0)
        self.assertEqual(modelo.supervivencia_en(l, 0), 1.0)
        with self.assertRaises(ValueError):
            modelo.supervivencia_en(l, 111)
        with self.assertRaises(ValueError):
            modelo.edad_de_supervivencia(l, 0)
        self.assertEqual(modelo.edad_de_supervivencia(l, 1.0), 0.0)
        self.assertIsNone(modelo.perfil(0.0, 55.0))
        self.assertIsNone(modelo.perfil(400.0, 90.0))
