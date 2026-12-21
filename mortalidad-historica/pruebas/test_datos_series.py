"""Los datos reales de Londres, Inglaterra, el cólera y las epidemias."""
from .apoyo import *  # noqa: F401,F403


class LondresYColeraTest(unittest.TestCase):
    def escribir(self, carpeta, nombre, cabecera, filas):
        ruta = Path(carpeta) / nombre
        with ruta.open("w", encoding="utf-8", newline="") as f:
            e = csv.writer(f)
            e.writerow(cabecera)
            e.writerows(filas)
        return ruta

    def test_construir_londres_salta_los_vacios_y_ordena(self):
        cab = ["Entity", "Year", "Deaths from Smallpox in London (X)", "Deaths from all causes in London (X)", "Tasa"]
        with tempfile.TemporaryDirectory() as tmp:
            ruta = self.escribir(tmp, "l.csv", cab, [
                ["UK", 1666, 38.0, 12738.0, 0.3], ["UK", 1665, 655, 97306, 0.7], ["UK", 1650, "", 5000, ""]])
            self.assertEqual(preparar_historicos.construir_londres(ruta), [
                [1665, 97306, 655, "verificado", preparar_constantes.FUENTE_LONDRES],
                [1666, 12738, 38, "verificado", preparar_constantes.FUENTE_LONDRES]])

    def test_construir_paises(self):
        with tempfile.TemporaryDirectory() as tmp:
            ruta = self.escribir(tmp, "p.csv", ["codigo", "pais", "tipo", "region"],
                                 [["GB", "Reino Unido", "estado", "Europa"], ["CL", "Chile", "estado", "América"]])
            self.assertEqual(preparar_historicos.construir_paises(ruta), [["CL", "Chile", "América"], ["GB", "Reino Unido", "Europa"]])

    def fila_colera(self, **cambios):
        fila = {"id": "c", "fuente": preparar_constantes.FUENTE_COLERA, "hasta": "1832", "muertes_min": "31000", "muertes_max": "31000"}
        return fila | cambios

    def test_la_cifra_de_colera_debe_ser_la_de_la_fuente(self):
        with tempfile.TemporaryDirectory() as tmp:
            ruta = self.escribir(tmp, "c.csv", ["Entity", "Year", "Cholera deaths"], [["GB", 1832, 31000], ["GB", 1849, 62000]])
            preparar_historicos.comprobar_colera(ruta, [self.fila_colera(), self.fila_colera(fuente="otra", muertes_min="1", muertes_max="2")])
            for malo in (self.fila_colera(muertes_min="30000"), self.fila_colera(muertes_max="32000"),
                         self.fila_colera(hasta="1900")):
                with self.assertRaises(SystemExit):
                    preparar_historicos.comprobar_colera(ruta, [malo])


class InglaterraTest(unittest.TestCase):
    def test_construir_inglaterra_salta_los_vacios_y_ordena(self):
        cab = ["Entity", "Year", "Crude Birth Rate (per 1,000) (X)", "Crude Death Rate (per 1,000) (X)"]
        with tempfile.TemporaryDirectory() as tmp:
            ruta = Path(tmp) / "i.csv"
            with ruta.open("w", encoding="utf-8", newline="") as f:
                e = csv.writer(f)
                e.writerow(cab)
                e.writerows([["England", 1546, 37.06, 31.24], ["England", 1541, 39.84, 29.41], ["England", 1543, "", 30.0]])
            self.assertEqual(preparar_historicos.construir_inglaterra(ruta), [
                [1541, "39.84", "29.41", "verificado", preparar_constantes.FUENTE_INGLATERRA],
                [1546, "37.06", "31.24", "verificado", preparar_constantes.FUENTE_INGLATERRA]])


class EpidemiasYLondresRealesTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.epidemias = {f["id"]: f for f in comun.filas_csv("epidemias")}
        cls.londres = {int(f["anio"]): f for f in comun.filas_csv("londres_muertes")}

    def test_los_numeros_citados_en_el_texto_de_la_peste_de_londres_son_los_de_la_serie(self):
        texto = self.epidemias["peste_de_londres_1665"]["mortalidad"]
        self.assertIn("97 306", texto)
        self.assertIn("12 738", texto)
        self.assertEqual(self.londres[1665]["muertes_totales"], "97306")
        self.assertEqual(self.londres[1666]["muertes_totales"], "12738")

    def test_las_filas_verificadas_traen_una_fuente_conocida(self):
        verificadas = {i: e for i, e in self.epidemias.items() if e["estado"] == "verificado"}
        self.assertEqual(set(verificadas), {"colera_gran_bretana_1831_1832", "colera_gran_bretana_1849", "colera_gran_bretana_1866"})
        for e in verificadas.values():
            self.assertEqual(e["fuente"], preparar_constantes.FUENTE_COLERA)
            self.assertEqual(e["muertes_min"], e["muertes_max"])

    def test_toda_epidemia_con_causa_la_tiene_en_el_glosario(self):
        causas = {f["causa_id"] for f in comun.filas_csv("causas_historicas")}
        for e in self.epidemias.values():
            if e["causa_id"]:
                self.assertIn(e["causa_id"], causas, e["id"])

    def test_la_serie_de_londres_es_la_de_1629_a_1902(self):
        self.assertEqual((min(self.londres), max(self.londres)), (1629, 1902))
        self.assertEqual(len(self.londres), 241)

    def test_epidemias_md_esta_al_dia_y_lista_todas(self):
        _, datos = validacion.validar()
        texto = (comun.RAIZ / "epidemias.md").read_text(encoding="utf-8")
        self.assertEqual(texto, epidemias_md.tabla_epidemias(datos))
        for e in self.epidemias.values():
            self.assertIn(e["nombre"], texto)
