"""preparar_datos.py: lectura de fuentes y códigos OMIM."""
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
