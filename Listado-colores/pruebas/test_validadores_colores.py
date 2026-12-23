"""Las reglas de colores.csv y de nombres-completos.csv."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class ColoresCsv(PruebaConErrores):
    def validar(self, filas):
        return errores_de(gt.validar_anotada, filas)

    def test_campo_vacio(self):
        self.assertCadaValorRompe("anotada", "nombre_es", ("  ",), "línea 5: hay campos vacíos", fila=3)

    def test_barra_vertical_o_salto_de_linea(self):
        for texto in ("a|b", "a\nb"):
            filas = real("anotada")
            filas[0]["significado_mistico"] += texto
            self.assertSoloError(self.validar(filas), "no puede llevar '|' ni saltos de línea")

    def test_nombre_con_mayuscula_o_espacio(self):
        self.assertCadaValorRompe("anotada", "nombre_ingles", ("AliceBlue", "alice blue"), "minúsculas sin espacios", solo=False)

    def test_nombre_repetido(self):
        filas = real("anotada")
        filas.insert(1, dict(filas[0]))
        self.assertSoloError(self.validar(filas), "nombre repetido: 'aliceblue'")

    def test_forma_natural_que_no_corresponde_al_nombre(self):
        self.assertCadaValorRompe("anotada", "forma_natural_en", ("alice blu", "Alice blue", "aliceblue ", "alice  blue"), "forma_natural_en debe ser", solo=False)

    def test_hex_invalido(self):
        self.assertCadaValorRompe("anotada", "hex", ("#f0f8ff", "F0F8FF", "#F0F8F", "#F0F8FFF", "#GGGGGG"), "hex inválido")

    def test_orden_roto(self):
        filas = real("anotada")
        filas[0], filas[1] = filas[1], filas[0]
        self.assertSoloError(self.validar(filas), "ordenadas por nombre_ingles")


class NombresCompletos(PruebaConErrores):
    def validar(self, filas):
        return errores_de(gt.validar_completa, filas)

    @staticmethod
    def fila(nombre, color="#000000", curada=""):
        return {"nombre_ingles": nombre, "hex": color, "curada": curada}

    def test_nombres_validos(self):
        self.assertEqual(self.validar([self.fila("Alpha"), self.fila("beta", curada="x"), self.fila("Gamma")]), [])

    def test_nombre_vacio_o_con_espacios_sobrantes(self):
        for nombre in ("", "  ", " Alpha", "Alpha "):
            self.assertHayError(self.validar([self.fila(nombre)]), "nombre vacío o con espacios sobrantes")

    def test_caracteres_prohibidos(self):
        for caracter in ('|', ',', '"', "\n"):
            self.assertHayError(self.validar([self.fila(f"Al{caracter}pha")]), "no puede llevar")

    def test_nombre_repetido_sin_distinguir_mayusculas(self):
        self.assertSoloError(self.validar([self.fila("Foo"), self.fila("foo")]), "nombre repetido")

    def test_hex_invalido(self):
        self.assertSoloError(self.validar([self.fila("Alpha", "#abcdef")]), "hex inválido")

    def test_curada_solo_vacia_o_x(self):
        self.assertSoloError(self.validar([self.fila("Alpha", curada="si")]), "curada debe ser vacía o 'x'")

    def test_orden_roto_sin_distinguir_mayusculas(self):
        self.assertSoloError(self.validar([self.fila("beta"), self.fila("Alpha")]), "ordenadas por nombre")
        self.assertEqual(self.validar([self.fila("Alpha"), self.fila("beta")]), [])
