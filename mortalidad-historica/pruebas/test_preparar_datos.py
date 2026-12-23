"""preparar_datos.py: lectura de fuentes."""
from .apoyo import *  # noqa: F401,F403


class PrepararDatosTest(unittest.TestCase):
    def test_decada_completa_se_promedia(self):
        serie = {a: float(a - 1800) for a in range(1800, 1810)}
        self.assertEqual(preparar_series.promedios_por_decada(serie), {1800: 4.5})

    def test_el_promedio_no_depende_de_la_version_de_python(self):
        # sum([0.1] * 10) da 0.9999999999999999 hasta Python 3.11 y 1.0 desde la 3.12; el promedio usa fsum, exacto en todas.
        self.assertEqual(preparar_series.promedios_por_decada({a: 0.1 for a in range(1800, 1810)}), {1800: 0.1})
        self.assertEqual(preparar_series.promedios_con_datos({a: 0.1 for a in range(1800, 1810)}, 1800, 1809), {1800: 0.1})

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
        return escribir_csv(Path(carpeta) / "owid.csv", ["Entity", "Year", "Life expectancy (Gapminder, UN)"],
                            [[entidad, 1900, 30] for entidad in entidades])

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
