"""categorias.csv: la frase de ejemplo y la ocurrencia de la forma en ella."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class CategoriasEjemplos(PruebaDeCategorias):
    def test_la_ocurrencia_es_la_forma_con_pocas_letras_mas(self):
        filas, fila = real_y_fila("categorias", idioma="en", concepto="black", categoria="VERB")
        self.assertEqual(fila["ocurrencia"], "blacked")  # dos letras más: vale
        fila.update(ocurrencia="blackened", ejemplo="They blackened the windows.")  # cuatro más: vale
        self.assertEqual(self.validar(filas), [])
        fila.update(ocurrencia="blackeners", ejemplo="The blackeners came.")  # seis más: no
        self.assertHayError(self.validar(filas), "debe ser la forma 'black' con a lo sumo 4 letras más")
        fila.update(ocurrencia="darken", ejemplo="They darken the windows.")
        self.assertHayError(self.validar(filas), "debe ser la forma 'black'")

    def test_un_nombre_propio_lleva_mayuscula(self):
        filas, fila = real_y_fila("categorias", idioma="en", concepto="peru", categoria="PROPN")
        fila.update(ocurrencia="peru", ejemplo="She was born in peru.")
        self.assertHayError(self.validar(filas), "un nombre propio se escribe con mayúscula inicial")

    def test_ejemplo_vacio_con_barra_o_sin_punto_final(self):
        for ejemplo, esperado in (("", "ejemplo vacío"), (" He wore a beige coat.", "espacios sobrantes"),
                                  ("He wore a beige | coat.", "'|' o saltos"), ("He wore a\nbeige coat.", "saltos de línea"),
                                  ("He wore a beige coat", "debe terminar en")):
            with self.subTest(ejemplo):
                filas, fila = real_y_fila("categorias", idioma="en", concepto="beige", categoria="ADJ")
                fila["ejemplo"] = ejemplo
                self.assertHayError(self.validar(filas), esperado)

    def test_toda_palabra_de_color_tiene_adjetivo(self):
        filas = [f for f in real("categorias") if not (f["idioma"] == "es" and f["concepto"] == "white" and f["categoria"] == "ADJ")]
        self.assertSoloError(self.validar(filas), "es/white no tiene la categoría ADJ")

    def test_los_signos_finales_validos(self):
        for final in ".!?":
            filas, fila = real_y_fila("categorias", idioma="en", concepto="beige", categoria="ADJ")
            fila["ejemplo"] = f"He wore a beige coat{final}"
            self.assertEqual(self.validar(filas), [], final)

    def test_la_frase_contiene_la_ocurrencia_como_palabra_entera(self):
        filas, fila = real_y_fila("categorias", idioma="es", concepto="lime", categoria="VERB")
        for ejemplo in ("Ella pinta las uñas.", "Ella limaba las uñas.", "Ella sublima las uñas."):
            fila["ejemplo"] = ejemplo
            self.assertHayError(self.validar(filas), "una vez como palabra entera, no 0")
        fila["ejemplo"] = "Lima es la capital."  # la mayúscula inicial no es la ocurrencia 'lima': no vale
        self.assertHayError(self.validar(filas), "una vez como palabra entera, no 0")

    def test_la_ocurrencia_sale_una_sola_vez_y_es_una_palabra_sin_signos(self):
        # ejemplos.conllu marca un solo token por frase: una ocurrencia repetida o con guion no tendría un token claro.
        filas, fila = real_y_fila("categorias", idioma="es", concepto="lime", categoria="VERB")
        fila["ejemplo"] = "Ella lima las uñas y lima la madera."
        self.assertSoloError(self.validar(filas), "una vez como palabra entera, no 2")
        filas, fila = real_y_fila("categorias", idioma="en", concepto="black", categoria="ADJ")
        fila.update(ocurrencia="black-", ejemplo="She wore a black- dress.")
        self.assertHayError(self.validar(filas), "debe tener solo letras y dígitos")
