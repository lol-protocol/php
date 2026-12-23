"""Los ayudantes de generar-tabla.py: ids, etiquetas y lectura de los CSV."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class Auxiliares(unittest.TestCase):
    def test_ids_de(self):
        self.assertEqual(gt.ids_de(""), [])
        self.assertEqual(gt.ids_de("a;b;;c"), ["a", "b", "c"])

    def test_etiqueta_base_con_y_sin_referencias(self):
        self.assertEqual(gt.etiqueta_base("derivado", "", gt.BASE_PSICOLOGICO, "../"), "derivado")
        self.assertEqual(gt.etiqueta_base("hay_estudios", "a;b", gt.BASE_PSICOLOGICO, "../"),
                         "hay estudios ([a](../referencias.md#a), [b](../referencias.md#b))")

    def test_leer_rechaza_una_cabecera_distinta(self):
        with tempfile.TemporaryDirectory() as carpeta:
            ruta = Path(carpeta) / "x.csv"
            ruta.write_text("a,b\n1,2\n", encoding="utf-8")
            self.assertEqual(gt.leer(ruta, ["a", "b"]), [{"a": "1", "b": "2"}])
            with self.assertRaises(SystemExit) as contexto:
                gt.leer(ruta, ["a", "c"])
            self.assertIn("cabecera inesperada", str(contexto.exception))

    def test_leer_rechaza_filas_con_mas_o_menos_campos_que_la_cabecera(self):
        with tempfile.TemporaryDirectory() as carpeta:
            ruta = Path(carpeta) / "x.csv"
            for fila in ("1", "1,2,3"):
                ruta.write_text(f"a,b\n1,2\n{fila}\n", encoding="utf-8")
                with self.assertRaises(SystemExit) as contexto:
                    gt.leer(ruta, ["a", "b"])
                self.assertIn("x.csv línea 3: debe tener 2 campos", str(contexto.exception), fila)
            ruta.write_text('a,b\n1,"2,3"\n', encoding="utf-8")  # con comillas, la coma es parte del texto
            self.assertEqual(gt.leer(ruta, ["a", "b"]), [{"a": "1", "b": "2,3"}])

    def test_leer_completa_acepta_tres_o_seis_columnas_y_nada_mas(self):
        with tempfile.TemporaryDirectory() as carpeta:
            ruta = Path(carpeta) / "completa.csv"
            with mock.patch.object(gt, "COMPLETA", ruta):
                ruta.write_text("nombre_ingles,hex,curada\nAlpha,#000000,x\n", encoding="utf-8")
                self.assertEqual(gt.leer_completa(), [{"nombre_ingles": "Alpha", "hex": "#000000", "curada": "x"}])
                ruta.write_text("nombre_ingles,hex,curada,css_cercano,delta_e,cercania\nAlpha,#000000,x,black,0.00,exacto\n",
                                encoding="utf-8")
                self.assertEqual(gt.leer_completa(), [{"nombre_ingles": "Alpha", "hex": "#000000", "curada": "x"}])
                ruta.write_text("nombre_ingles,hex\nAlpha,#000000\n", encoding="utf-8")
                with self.assertRaises(SystemExit):
                    gt.leer_completa()
