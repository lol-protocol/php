"""Bordes pequeños de varios módulos: años abiertos, marcas del README, sección «Atención» y lectores de Gapminder."""
from .apoyo import *  # noqa: F401,F403
import resumen_readme


class BordesTest(unittest.TestCase):
    def test_los_anios_de_una_epidemia_abierta_o_de_un_solo_anio(self):
        self.assertEqual(epidemias_md._anios_de({"desde": "1347", "hasta": ""}), "1347-…")
        self.assertEqual(epidemias_md._anios_de({"desde": "1665", "hasta": "1665"}), "1665")
        self.assertEqual(epidemias_md._anios_de({"desde": "1347", "hasta": "1353"}), "1347-1353")

    def test_el_readme_sin_las_marcas_del_resumen_es_un_error(self):
        with self.assertRaises(SystemExit):
            resumen_readme.con_resumen("# Sin marcas\n", {})

    def test_el_modelo_pide_los_24_grupos_de_edad_por_sexo(self):
        with mock.patch.object(modelo, "filas_csv", lambda nombre: [{"sexo": "M", "edad": "0"}]):
            with self.assertRaises(ValueError):
                modelo.coeficientes.__wrapped__("M")   # sin la caché, que ya tiene los datos reales

    def test_la_atencion_nombra_cada_clase_y_corta_en_el_maximo(self):
        abierta = {"resultado": "dudoso", "termino": "tisis", "idioma": "spa", "causa_id": "tb", "revisor": "ana",
                   "fecha": "2026-01-01", "nota": "¿seguro?"}
        caducada = {**abierta, "resultado": "correcto"}
        lineas = revisiones_md._atencion([abierta, abierta], [caducada], [("spa", "tisis", "tb")], [abierta], maximo=1)
        self.assertEqual(len(lineas), 4)
        self.assertTrue(lineas[0].startswith("- **dudoso**: «tisis» (spa, tb), ana, 2026-01-01: ¿seguro?"))
        self.assertIn("**caducada**", lineas[1])
        self.assertIn("**desacuerdo**", lineas[2])
        self.assertIn("**huérfana**", lineas[3])

    def test_gapminder_traduce_alfa3_a_alfa2_y_se_detiene_ante_un_codigo_nuevo(self):
        codigos = [{"codigo": "CL", "codigo_owid": "CHL", "nombre_iso": "Chile"}]
        with tempfile.TemporaryDirectory() as tmp:
            ruta = escribir_csv(Path(tmp) / "g.csv", ["geo", "time", "valor"], [["chl", 1900, 33.5], ["chl", 1910, ""]])
            self.assertEqual(preparar_lectores.leer_gapminder(ruta, "geo", "valor", codigos), {"CL": {1900: 33.5}})
            ruta = escribir_csv(Path(tmp) / "h.csv", ["geo", "time", "valor"], [["zzz", 1900, 1]])
            with self.assertRaises(SystemExit) as error:
                preparar_lectores.leer_gapminder(ruta, "geo", "valor", codigos)
        self.assertIn("Códigos de Gapminder sin país ni omisión", str(error.exception))
