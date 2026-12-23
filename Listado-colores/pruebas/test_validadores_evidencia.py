"""Las reglas de evidencia.csv."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class Evidencia(PruebaConErrores):
    def validar(self, filas):
        errores, usadas = [], set()
        ids = gt.validar_referencias(real("referencias"), [])
        gt.validar_evidencia(filas, real("anotada"), ids, errores, usadas)
        return errores, usadas

    def test_registra_las_referencias_usadas(self):
        errores, usadas = self.validar(real("evidencia"))
        self.assertEqual(errores, [])
        self.assertIn("jonauskaite2020", usadas)
        self.assertIn("leland2016", usadas)

    def test_debe_tener_una_fila_por_color_en_su_orden(self):
        filas = real("evidencia")
        filas.reverse()
        self.assertSoloError(self.validar(filas)[0], "una fila por color de colores.csv")
        self.assertSoloError(self.validar(filas[:-1])[0], "una fila por color de colores.csv")

    def test_base_no_valida(self):
        for campo in ("base_psicologico", "base_mistico"):
            filas = real("evidencia")
            filas[0][campo] = "otra"
            self.assertHayError(self.validar(filas)[0], "base no válida")

    def test_color_con_estudios_sin_citar_el_estudio(self):
        self.assertCadaValorRompe("evidencia", "referencias_psicologico", ("",), "tiene estudios pero no cita jonauskaite2020", nombre_ingles="red", resultado=lambda r: r[0])

    def test_psicologico_derivado_sin_referencias(self):
        self.assertCadaValorRompe("evidencia", "referencias_psicologico", ("jonauskaite2020",), "un significado derivado no lleva referencias psicológicas", base_psicologico="derivado", resultado=lambda r: r[0])

    def test_mistico_derivado_sin_referencias(self):
        self.assertCadaValorRompe("evidencia", "referencias_mistico", ("leland2016",), "un significado derivado no lleva referencias místicas", base_mistico="derivado", resultado=lambda r: r[0])

    def test_tradicion_moderna_debe_citar_a_leland(self):
        self.assertCadaValorRompe("evidencia", "referencias_mistico", ("",), "es tradición moderna pero no cita leland2016", base_mistico="tradicion_moderna", resultado=lambda r: r[0])

    def test_referencias_desordenadas_o_repetidas(self):
        ids = sorted(f["id"] for f in REAL["referencias"])
        self.assertCadaValorRompe("evidencia", "referencias_mistico", (f"{ids[1]};{ids[0]}", f"{ids[0]};{ids[0]}"), "debe ir ordenado y sin repetidos", base_mistico="tradicion", resultado=lambda r: r[0])

    def test_referencia_desconocida(self):
        self.assertCadaValorRompe("evidencia", "referencias_mistico", ("no-existe",), "referencia desconocida 'no-existe'", base_mistico="tradicion", resultado=lambda r: r[0])

    def test_los_colores_con_estudios_son_exactamente_los_indicados(self):
        filas, fila = real_y_fila("evidencia", nombre_ingles="red")
        fila["base_psicologico"], fila["referencias_psicologico"] = "derivado", ""
        self.assertSoloError(self.validar(filas)[0], "los colores con estudios deben ser exactamente")
