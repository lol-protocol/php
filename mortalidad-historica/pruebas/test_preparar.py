"""preparar_datos.py: lectura de fuentes, glosario ampliado, bandas y alias."""
from .apoyo import *  # noqa: F401,F403


class PrepararDatosTest(unittest.TestCase):
    def test_decada_completa_se_promedia(self):
        serie = {a: float(a - 1800) for a in range(1800, 1810)}
        self.assertEqual(preparar_series.promedios_por_decada(serie), {1800: 4.5})

    def test_decada_con_un_anio_faltante_se_omite(self):
        serie = {a: 30.0 for a in range(1800, 1820) if a != 1805}
        self.assertEqual(preparar_series.promedios_por_decada(serie), {1810: 30.0})

    def test_fuera_del_rango_no_entra(self):
        serie = {a: 30.0 for a in range(1790, 1800)} | {a: 50.0 for a in range(2010, 2020)}
        self.assertEqual(preparar_series.promedios_por_decada(serie), {})

    def test_construir(self):
        e0 = {"XX": {a: 30.0 for a in range(1900, 1910)} | {a: 60.0 for a in range(1950, 1960)}}
        q5 = {"XX": {a: 300.0 for a in range(1900, 1910)}}
        mujeres = {"XX": {a: 64.0 for a in range(1950, 1960)}, "YY": {a: 70.0 for a in range(1950, 1960)}}
        filas = preparar_construir.construir(e0, q5, mujeres, {})
        resumen = [(f[0], f[1], f[2], f[3], f[4], f[5], f[6], f[9]) for f in filas]
        self.assertEqual(resumen, [
            ("XX", 1900, 1909, "T", 0, "30.0", "", "C"),
            ("XX", 1950, 1959, "T", 0, "60.0", "", "B"),
            ("XX", 1900, 1909, "T", 5, "37.4", "0.700", "C"),   # (30 - 0,3) / 0,7 - 5; en 1950 no hay mortalidad 0-5
            ("XX", 1950, 1959, "F", 0, "64.0", "", "B"),
            ("YY", 1950, 1959, "F", 0, "70.0", "", "B"),         # país solo con datos por sexo
        ])

    def test_toda_fila_construida_es_valida(self):
        e0 = {"XX": {a: 30.0 for a in range(1900, 1910)}}
        q5 = {"XX": {a: 300.0 for a in range(1900, 1910)}}
        with tempfile.TemporaryDirectory() as tmp, mock.patch.object(validacion_base, "DATOS", Path(tmp)):
            escribir(Path(tmp), "esperanza_vida", preparar_construir.construir(e0, q5, {}, {}))
            errores = validacion_base.Errores()
            validacion_series.validar_esperanza_vida(errores, {"XX": "América"})
            self.assertEqual(errores.lista, [])

    CODIGOS = [{"codigo": "RU", "codigo_owid": "RUS", "nombre_iso": "Russian Federation"},
               {"codigo": "CL", "codigo_owid": "CHL", "nombre_iso": "Chile"}]

    def escribir_owid(self, carpeta, entidades):
        ruta = Path(carpeta) / "owid.csv"
        with ruta.open("w", encoding="utf-8", newline="") as f:
            e = csv.writer(f)
            e.writerow(["Entity", "Year", "Life expectancy (Gapminder, UN)"])
            for entidad in entidades:
                e.writerow([entidad, 1900, 30])
        return ruta

    def test_owid_resuelve_alias_y_omite_regiones(self):
        with tempfile.TemporaryDirectory() as tmp:
            ruta = self.escribir_owid(tmp, ["Russia", "Chile", "World", "Europe"])
            self.assertEqual(sorted(preparar_lectores.leer_owid(ruta, self.CODIGOS)), ["CL", "RU"])

    def test_owid_con_un_nombre_nuevo_falla_en_vez_de_perder_un_pais(self):
        with tempfile.TemporaryDirectory() as tmp:
            ruta = self.escribir_owid(tmp, ["Chile", "Atlantis"])
            with self.assertRaises(SystemExit) as error:
                preparar_lectores.leer_owid(ruta, self.CODIGOS)
            self.assertIn("Atlantis", str(error.exception))

    def test_los_alias_apuntan_a_codigos_distintos_y_no_se_pisan_con_los_omitidos(self):
        self.assertEqual(len(set(preparar_alias.ALIAS_OWID.values())), len(preparar_alias.ALIAS_OWID))
        self.assertEqual(set(preparar_alias.ALIAS_OWID) & preparar_alias.OMITIDOS_OWID, set())
        self.assertEqual(set(preparar_alias.ALIAS_GAPMINDER) & preparar_alias.OMITIDOS_GAPMINDER, set())


class OmimTest(unittest.TestCase):
    OBO = ("format-version: 1.2\n\n"
           "[Term]\nid: MONDO:0009061\nname: cystic fibrosis\nxref: OMIM:219700\nxref: Orphanet:586\n\n"
           "[Term]\nid: MONDO:0000001\nname: viejo\nis_obsolete: true\nxref: OMIM:111111\n\n"
           "[Term]\nid: MONDO:0009861\nname: phenylketonuria\nxref: OMIM:261600\n")

    def con_obo(self):
        d = tempfile.TemporaryDirectory()
        self.addCleanup(d.cleanup)
        ruta = Path(d.name) / "m.obo"
        ruta.write_text(self.OBO, encoding="utf-8")
        return ruta

    def test_lee_los_xref_de_omim(self):
        mondo = preparar_historicos.omim_de_mondo(self.con_obo())
        self.assertEqual(mondo["MONDO:0009061"], (["219700"], False))
        self.assertEqual(mondo["MONDO:0000001"], (["111111"], True))

    def test_un_omim_que_es_xref_de_su_mondo_pasa(self):
        preparar_historicos.comprobar_omim(self.con_obo(), [{"id": "fq", "omim": "219700", "mondo": "MONDO:0009061"}, {"id": "sin", "omim": "", "mondo": ""}])

    def test_un_omim_que_no_es_xref_de_su_mondo_falla(self):
        for fila in ({"id": "x", "omim": "305900", "mondo": "MONDO:0009061"},      # otro código
                     {"id": "x", "omim": "219700", "mondo": "MONDO:9999999"},      # término que no existe
                     {"id": "x", "omim": "111111", "mondo": "MONDO:0000001"}):     # término obsoleto
            with self.assertRaises(SystemExit):
                preparar_historicos.comprobar_omim(self.con_obo(), [fila])

    def test_todo_omim_de_los_datos_trae_su_mondo(self):
        for f in comun.filas_csv("hereditarias"):
            if f["omim"]:
                self.assertRegex(f["mondo"], r"^MONDO:\d{7}$", f["id"])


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
