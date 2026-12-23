"""Las reglas de significados-idiomas.csv y de significados-culturales.csv."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class Significados(PruebaConErrores):
    def validar(self, filas):
        return errores_de(gt.validar_significados, filas, real("anotada"))

    def test_falta_una_combinacion(self):
        filas = real("significados")
        del filas[10]
        self.assertSoloError(self.validar(filas), "faltan 1 combinaciones idioma/color")

    def test_significado_sin_traducir(self):
        filas = real("significados")
        es = {f["nombre_ingles"]: f for f in REAL["anotada"]}
        filas[0]["significado_mistico"] = es[filas[0]["nombre_ingles"]]["significado_mistico"]
        self.assertSoloError(self.validar(filas), "significado_mistico de")

    def test_idioma_desconocido_o_espanol(self):
        self.assertCadaValorRompe("significados", "idioma", ("xx", "es"), "idioma desconocido o español", solo=False)

    def test_color_que_no_esta_en_colores_csv(self):
        self.assertCadaValorRompe("significados", "nombre_ingles", ("nocolor",), "'nocolor' no está en colores.csv", solo=False)

    def test_fila_repetida(self):
        filas = real("significados")
        filas.insert(1, dict(filas[0]))
        self.assertSoloError(self.validar(filas), "repetido")

    def test_campo_vacio_con_espacios_sobrantes_o_con_barra(self):
        for texto, fragmento in (("", "vacío o con espacios"), (" x ", "vacío o con espacios"), ("a|b", "no puede llevar '|'")):
            filas = real("significados")
            filas[0]["significado_psicologico"] = texto
            self.assertSoloError(self.validar(filas), fragmento)

    def test_orden_roto(self):
        filas = real("significados")
        filas[0], filas[1] = filas[1], filas[0]
        self.assertSoloError(self.validar(filas), "ordenadas por nombre_ingles")


class Culturales(PruebaConErrores):
    def validar(self, filas):
        errores, usadas = [], set()
        ids = gt.validar_referencias(real("referencias"), [])
        gt.validar_culturales(filas, real("anotada"), ids, errores, usadas)
        return errores

    def test_color_ambito_o_solidez_no_validos(self):
        for campo, valor in (("color", "nocolor"), ("ambito", "atlantida"), ("solidez", "total")):
            filas = real("culturales")
            filas[0][campo] = valor
            self.assertSoloError(self.validar(filas), "color, ámbito o solidez no válidos")

    def test_matiz_vacio_o_con_barra(self):
        self.assertCadaValorRompe("culturales", "matiz", ("", "a|b", "a\nb"), "matiz vacío o con")

    def test_sin_referencias(self):
        self.assertCadaValorRompe("culturales", "referencias", ("",), "necesita al menos una referencia")

    def test_referencia_desconocida(self):
        self.assertCadaValorRompe("culturales", "referencias", ("no-existe",), "referencia desconocida 'no-existe'")

    def test_orden_roto(self):
        filas = real("culturales")
        filas[0], filas[-1] = filas[-1], filas[0]
        self.assertSoloError(self.validar(filas), "ordenadas por color")
