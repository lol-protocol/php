"""El hex cotidiano y los cálculos que se hacen una sola vez."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class HexCotidiano(unittest.TestCase):
    def test_solo_cuentan_las_entradas_curadas_con_el_mismo_nombre(self):
        completa = [{"nombre_ingles": "Lime", "hex": "#AAFF32", "curada": "x"},
                    {"nombre_ingles": "Navy", "hex": "#01153E", "curada": ""},
                    {"nombre_ingles": "limes", "hex": "#000000", "curada": "x"}]
        anotada = [{"nombre_ingles": "lime", "hex": "#00FF00"}, {"nombre_ingles": "green", "hex": "#008000"}]
        self.assertEqual(gt.hex_cotidiano_de_concepto("lime", completa, anotada), "#AAFF32", "sin distinguir mayúsculas")
        self.assertEqual(gt.hex_cotidiano_de_concepto("navy", completa, anotada), "", "una entrada no curada no vale")
        self.assertEqual(gt.hex_cotidiano_de_concepto("red", completa, anotada), "", "sin entrada: vacío, no el hex CSS")

    def test_una_entrada_que_es_el_hex_de_otro_color_css_se_descarta(self):
        anotada = [{"nombre_ingles": "lime", "hex": "#00FF00"}, {"nombre_ingles": "green", "hex": "#008000"}]
        completa = [{"nombre_ingles": "Green", "hex": "#00FF00", "curada": "x"}, {"nombre_ingles": "Lime", "hex": "#00FF00", "curada": "x"}]
        self.assertEqual(gt.hex_cotidiano_de_concepto("green", completa, anotada), "", "#00FF00 es lime de CSS, no un verde corriente")
        self.assertEqual(gt.hex_cotidiano_de_concepto("lime", completa, anotada), "#00FF00", "el propio color CSS no se descarta")

    def test_valores_reales_que_motivan_la_columna(self):
        for concepto, esperado in (("lime", "#AAFF32"), ("khaki", "#C3B091"), ("violet", "#9A0EEA"), ("green", "")):
            self.assertEqual(gt.hex_cotidiano_de_concepto(concepto, REAL["completa"], REAL["anotada"]), esperado, concepto)
        self.assertEqual(gt.hex_cotidiano_de_concepto("navy", REAL["completa"], REAL["anotada"]), "", "navy no está curado")

    def test_el_hex_de_referencia_no_cambia(self):
        # El hex CSS sigue siendo el de referencia: la columna nueva no lo reemplaza.
        self.assertEqual(gt.hex_de_concepto("lime", REAL["anotada"], REAL["completa"]), "#00FF00")

    def test_sqlite_lleva_la_columna_en_conceptos(self):
        conexion = exportes.construir_sqlite(":memory:", {**datos_reales(), "completa": [], "cercanias": []})
        self.addCleanup(conexion.close)
        self.assertEqual(conexion.execute("SELECT hex, hex_cotidiano FROM conceptos WHERE concepto = 'lime'").fetchone(), ("#00FF00", "#AAFF32"))
        self.assertEqual(conexion.execute("SELECT hex_cotidiano FROM conceptos WHERE concepto = 'navy'").fetchone(), ("",))


class UnaSolaVez(unittest.TestCase):
    """Lo que main() calcula una vez y reparte da lo mismo que calcularlo cada quien por su cuenta."""

    def test_el_gazetteer_y_los_patrones_con_filas_ya_calculadas_son_iguales(self):
        datos = datos_reales()
        filas = exportes.filas_gazetteer(datos)
        self.assertEqual(exportes.gazetteer_tsv(datos, filas), exportes.gazetteer_tsv(datos))
        self.assertEqual(exportes.spacy_patrones(datos, filas), exportes.spacy_patrones(datos))

    def test_una_pagina_y_la_validacion_de_alias_con_el_alias_ya_calculado_son_iguales(self):
        datos = datos_reales()
        for codigo, etiqueta in (("es", "Español"), ("ja", "Japonés")):
            args = (codigo, etiqueta, datos["anotada"], datos["significados"], datos["lexico"], REAL["completa"], datos["evidencia"],
                    datos["culturales"])
            self.assertEqual(gt.pagina_idioma(*args, datos["alias"]), gt.pagina_idioma(*args))
        e1, e2 = [], []
        gt.validar_alias(datos["anotada"], real("significados"), e1, datos["alias"])
        gt.validar_alias(datos["anotada"], real("significados"), e2)
        self.assertEqual((e1, e2), ([], []))

    def test_construir_datos_trae_todo_lo_que_piden_los_consumidores(self):
        datos = datos_reales()
        self.assertEqual(sorted(datos), ["alias", "anotada", "categorias", "cercanias", "completa", "culturales", "evidencia",
                                          "hex_concepto", "hex_cotidiano", "idiomas", "lexico", "referencias", "significados"])
        self.assertEqual(set(datos["hex_concepto"]), set(gt.CONCEPTOS))
        self.assertEqual(set(datos["hex_cotidiano"]), set(gt.CONCEPTOS))
