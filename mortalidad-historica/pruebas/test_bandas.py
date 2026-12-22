"""Las bandas de incertidumbre y los datos de Riley."""
from .apoyo import *  # noqa: F401,F403


class BandasYRileyTest(unittest.TestCase):
    def test_banda_de_cada_epoca(self):
        self.assertEqual(preparar_series.banda_de(1950), (0.6, 0.07, "medida"))
        self.assertEqual(preparar_series.banda_de(2000), (0.6, 0.07, "medida"))
        self.assertEqual(preparar_series.banda_de(1949 - 9), (5.0, 0.20, "supuesto"))
        self.assertEqual(preparar_series.banda_de(1800), (8.0, 0.25, "supuesto"))
        self.assertEqual(preparar_series.banda_de(1540), (10.0, 0.30, "supuesto"))

    def test_las_esquinas_no_juntan_mucha_esperanza_con_mucha_mortalidad_infantil(self):
        esquinas = preparar_bandas._esquinas(100.0, 50.0, 3.0, 0.2)
        self.assertEqual(esquinas[0], (100.0, 50.0))
        for q, e in esquinas:
            self.assertFalse(q > 100.0 and e > 50.0, (q, e))
            self.assertFalse(q < 100.0 and e < 50.0, (q, e))

    def test_banda_a_los_5_contiene_al_valor_central(self):
        central = preparar_series.esperanza_a_los_5(40.0, 300.0)[0]
        bajo, alto = preparar_bandas.banda_a_los_5(300.0, 40.0, 5.0, 0.2)
        self.assertLess(bajo, central)
        self.assertGreater(alto, central)
        self.assertLess(alto - bajo, 15)  # con las esquinas incoherentes pasaba de 24 años

    def test_la_banda_se_estrecha_con_una_fuente_mas_firme(self):
        ancha = preparar_bandas.banda_a_los_5(300.0, 40.0, 5.0, 0.2)
        estrecha = preparar_bandas.banda_a_los_5(300.0, 40.0, 0.6, 0.07)
        self.assertLess(estrecha[1] - estrecha[0], ancha[1] - ancha[0])

    def test_promedios_con_datos_usa_los_anios_que_hay(self):
        self.assertEqual(preparar_series.promedios_con_datos({1541: 30.0, 1546: 40.0, 1553: 50.0}, 1500, 1799), {1540: 35.0, 1550: 50.0})
        self.assertEqual(preparar_series.promedios_con_datos({1850: 30.0}, 1500, 1799), {})

    def test_riley_resuelve_alias_omite_territorios_y_falla_con_un_nombre_nuevo(self):
        cabecera = ["Entity", "Year", "Life expectancy"]
        codigos = [{"codigo": "GB", "codigo_owid": "GBR", "nombre_iso": "United Kingdom"},
                   {"codigo": "FO", "codigo_owid": "FRO", "nombre_iso": "Faroe Islands"}]
        with tempfile.TemporaryDirectory() as tmp:
            ruta = Path(tmp) / "r.csv"
            for entidades, falla in ((["United Kingdom", "Faeroe Islands", "Niue", "World"], False), (["Atlantis"], True)):
                with ruta.open("w", encoding="utf-8", newline="") as f:
                    e = csv.writer(f)
                    e.writerow(cabecera)
                    for entidad in entidades:
                        e.writerow([entidad, 1750, 36.5])
                if falla:
                    with self.assertRaises(SystemExit):
                        preparar_lectores.leer_riley(ruta, codigos)
                else:
                    self.assertEqual(sorted(preparar_lectores.leer_riley(ruta, codigos)), ["FO", "GB"])

    def test_construir_agrega_las_decadas_anteriores_a_1800_solo_para_la_edad_0(self):
        filas = preparar_construir.construir({}, {}, {}, {}, riley={"GB": {1541: 30.0, 1546: 40.0, 1795: 38.0, 1850: 99.0}})
        self.assertEqual([(f[0], f[1], f[3], f[4], f[5], f[9], f[11]) for f in filas], [
            ("GB", 1540, "T", 0, "35.0", "C", preparar_constantes.FUENTE_RILEY),
            ("GB", 1790, "T", 0, "38.0", "C", preparar_constantes.FUENTE_RILEY)])
        self.assertEqual((filas[0][7], filas[0][8]), ("25.0", "45.0"))   # ± 10 años: banda supuesta antes de 1800

    def test_regiones_antes_de_1800_con_el_valor_previo_a_la_transicion(self):
        cabecera = ["Entity", "Year", "Life expectancy"]
        with tempfile.TemporaryDirectory() as tmp:
            ruta = Path(tmp) / "r.csv"
            with ruta.open("w", encoding="utf-8", newline="") as f:
                e = csv.writer(f)
                e.writerow(cabecera)
                for fila in (["Europe", 1770, 34.3], ["Europe", 1800, 33.3], ["Americas", 1770, 34.8], ["World", 1770, 28.7], ["Chile", 1770, 1]):
                    e.writerow(fila)
            regiones = preparar_lectores.leer_riley_regiones(ruta)
        self.assertEqual(regiones, {"R:Europa": {1770: 34.3}, "R:América": {1770: 34.8}})   # solo antes de 1800, sin «World» ni países
        filas = preparar_construir.construir({}, {}, {}, {}, riley_regiones=regiones)
        self.assertEqual([(f[0], f[1], f[4], f[5], f[9]) for f in filas], [("R:América", 1770, 0, "34.8", "C"), ("R:Europa", 1770, 0, "34.3", "C")])

    def test_si_el_modelo_no_cuadra_las_cifras_de_la_fuente_no_se_deriva_nada_de_ellas(self):
        # Gapminder da a Barbados más de 550 por mil de mortalidad de 0 a 5 años con una esperanza de 32 años.
        e0 = {"BB": {a: 32.1 for a in range(1890, 1900)}}
        q5 = {"BB": {a: 655.0 for a in range(1890, 1900)}}
        filas = preparar_construir.construir(e0, q5, {}, {}, edades_modelo=preparar_constantes.EDADES_DEL_MODELO)
        self.assertEqual([(f[3], f[4]) for f in filas], [("T", 0)])      # solo la esperanza al nacer
        self.assertEqual(preparar_construir.construir.sin_modelo, [("T", "BB", 1890)])
        # Sin pedir el modelo, la identidad sí da una cifra (que sería absurda: 86 años a los 5).
        self.assertEqual(len(preparar_construir.construir(e0, q5, {}, {})), 2)

    def test_mujeres_y_hombres_usan_la_mortalidad_infantil_de_ambos_sexos(self):
        e0 = {"XX": {a: 70.0 for a in range(1950, 1960)}}
        q5 = {"XX": {a: 50.0 for a in range(1950, 1960)}}
        mujeres = {"XX": {a: 73.0 for a in range(1950, 1960)}}
        filas = preparar_construir.construir(e0, q5, mujeres, {}, edades_modelo=(15, 60))
        de_ellas = [(f[4], f[11]) for f in filas if f[3] == "F"]
        self.assertEqual(de_ellas, [(0, preparar_constantes.FUENTE_SEXO), (5, preparar_constantes.FUENTE_MODELO_SEXO), (15, preparar_constantes.FUENTE_MODELO_SEXO), (60, preparar_constantes.FUENTE_MODELO_SEXO)])
        f5 = next(f for f in filas if f[3] == "F" and f[4] == 5)
        self.assertEqual(f5[6], "")   # sin supervivencia: sería la de ambos sexos
