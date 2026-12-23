"""Las reglas del léxico básico: columnas, etiquetas, orden y hex de referencia."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class LexicoOtros(PruebaDeLexico):
    def test_la_misma_forma_con_otros_rasgos_no_es_repetida(self):
        # Pasa en checo y polaco: la forma de dos flexiones coincide y solo cambian los rasgos.
        filas = real("lexico")
        i = primera(filas, tipo="flexion")
        otros = [r for r in gt.RASGOS_FLEXION if r != filas[i]["rasgos"]]
        filas.insert(i + 1, {**filas[i], "rasgos": otros[0]})
        self.assertEqual(self.validar(filas), [])

    def test_concepto_idioma_o_tipo_desconocido(self):
        for campo, valor in (("concepto", "nocolor"), ("idioma", "xx"), ("tipo", "otro")):
            filas = real("lexico")
            filas[0][campo] = valor
            self.assertHayError(self.validar(filas), "concepto, idioma o tipo desconocido")

    def test_forma_vacia_con_espacios_comillas_o_barra(self):
        self.assertCadaValorRompe("lexico", "forma", ("", " x", "x ", 'a"b', "a|b"), "forma vacía", tipo="sinonimo", solo=False)

    def test_etiqueta_de_sinonimo_o_variante(self):
        filas, fila = real_y_fila("lexico", tipo="sinonimo")
        fila["rasgos"] = "foo=bar"
        self.assertSoloError(self.validar(filas), "etiqueta no válida")
        fila["rasgos"] = "registro=coloquial"
        self.assertEqual(self.validar(filas), [])

    def test_orden_roto(self):
        filas = real("lexico")
        filas[0], filas[-1] = filas[-1], filas[0]
        self.assertSoloError(self.validar(filas), "ordenadas por concepto, idioma y tipo")

    def test_concepto_sin_hex_de_referencia(self):
        errores = []
        gt.validar_lexico(real("lexico"), [], [], errores)
        sin_hex = [e for e in errores if "no está en colores.csv ni en nombres-completos.csv" in e]
        self.assertEqual(len(sin_hex), len(gt.CONCEPTOS))

    def test_hex_de_concepto_prefiere_el_color_css(self):
        anotada = [{"nombre_ingles": "gold", "hex": "#FFD700"}]
        completa = [{"nombre_ingles": "Gold", "hex": "#111111"}, {"nombre_ingles": "Lilac", "hex": "#CEA2FD"}]
        self.assertEqual(gt.hex_de_concepto("gold", anotada, completa), "#FFD700")
        self.assertEqual(gt.hex_de_concepto("lilac", anotada, completa), "#CEA2FD")
        self.assertIsNone(gt.hex_de_concepto("nocolor", anotada, completa))
