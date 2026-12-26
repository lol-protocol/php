"""Los paquetes de revisión: un CSV por idioma con todos sus textos."""
from .apoyo import *  # noqa: F401,F403


class PruebasDeLosPaquetesDeRevision(unittest.TestCase):
    """revision/<idioma>.csv: todos los textos de un idioma, con el español y el inglés al lado, para una persona nativa."""

    @classmethod
    def setUpClass(cls):
        cls.datos = cargar_datos()
        cls.archivos = esperados()

    def test_hay_un_paquete_por_idioma_con_todos_los_textos(self):
        esperadas = len(list(generar.textos_de(self.datos))) // len(generar.IDIOMAS)
        for codigo in generar.IDIOMAS:
            filas = list(csv.DictReader(io.StringIO(self.archivos[generar.SALIDA_REVISION / f"{codigo}.csv"])))
            self.assertEqual(len(filas), esperadas, codigo)
            self.assertEqual(list(filas[0]), ["donde", "es", "en", "texto", "correccion", "nota"], codigo)
            self.assertTrue(all(f["correccion"] == "" and f["nota"] == "" for f in filas), codigo)
            self.assertTrue(all(f["texto"].strip() for f in filas), codigo)

    def test_las_claves_no_se_repiten_y_el_texto_es_el_del_idioma(self):
        filas = list(csv.DictReader(io.StringIO(self.archivos[generar.SALIDA_REVISION / "sw.csv"])))
        claves = [f["donde"] for f in filas]
        self.assertEqual(len(claves), len(set(claves)))
        aries = next(f for f in filas if f["donde"] == "aries/nombres")
        self.assertEqual((aries["es"], aries["en"], aries["texto"]), ("Aries", "Aries", "Kondoo dume"))
        self.assertIn("espiritus/cualidades/proteccion", claves)
        self.assertIn("arboles/arboles/roble", claves)
        self.assertIn("numerologia/terminos/titulo", claves)

    def test_en_espanol_la_columna_texto_repite_la_suya(self):
        filas = list(csv.DictReader(io.StringIO(self.archivos[generar.SALIDA_REVISION / "es.csv"])))
        self.assertTrue(all(f["texto"] == f["es"] for f in filas))

    def test_los_paquetes_committeados_estan_al_dia(self):
        for codigo in generar.IDIOMAS:
            ruta = generar.SALIDA_REVISION / f"{codigo}.csv"
            self.assertEqual(ruta.read_text(encoding="utf-8"), self.archivos[ruta], codigo)
