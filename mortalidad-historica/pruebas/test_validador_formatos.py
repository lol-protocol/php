"""El validador de datos/ con datos inventados: valores que Python lee «por las buenas» y filas con campos de más o de menos."""
from .apoyo import *  # noqa: F401,F403
from validacion_base import como_entero, como_numero

ESPERANZA = {"codigo": "CL", "desde": "1950", "hasta": "1959", "sexo": "F", "edad": "0", "esperanza_restante": "60",
             "supervivencia_hasta_edad": "", "incertidumbre_baja": "59", "incertidumbre_alta": "61", "calidad": "B",
             "estado": "borrador", "fuente": ""}


class NumerosTest(unittest.TestCase):
    def test_solo_cifras_normales(self):
        for malo in ("1_629", " 1629", "1629 ", "1629\n", "+5", "٧٢", "", None, "1.5", "-"):
            self.assertIsNone(como_entero(malo), repr(malo))
        for malo in ("3_9.84", " 1.5", "1.5\n", "nan", "inf", "٧.٢", "", None, "1,5", "."):
            self.assertIsNone(como_numero(malo), repr(malo))

    def test_los_validos_siguen_valiendo(self):
        self.assertEqual([como_entero(t) for t in ("0", "-3000", "1885")], [0, -3000, 1885])
        self.assertEqual([como_numero(t) for t in ("-0.5", "12", "0.0", "1.2e-05")], [-0.5, 12.0, 0.0, 1.2e-05])


class FormatosTest(Plantilla):
    def test_la_plantilla_es_valida(self):
        escribir(self.datos, "esperanza_vida", [list(ESPERANZA.values())])
        self.assertEqual(self.errores(), [])

    def test_margen_que_no_es_un_numero(self):
        for campo in ("incertidumbre_baja", "incertidumbre_alta"):
            escribir(self.datos, "esperanza_vida", [list({**ESPERANZA, campo: "abc"}.values())])
            self.assertHayError("esperanza_vida.csv fila 2", f"{campo} «abc»", msg=campo)

    def test_fecha_que_no_existe(self):
        huella = textos.huella("tisis", "spa", "tuberculosis", "alta")
        for fecha in ("2026-13-45", "2026-02-30", "20261120", "2026-11-20\n"):
            escribir(self.datos, "revisiones", [("spa", "tisis", "tuberculosis", huella, "correcto", "Ana", fecha, "")])
            self.assertHayError("AAAA-MM-DD", msg=repr(fecha))

    def test_codigos_con_un_salto_de_linea_o_cifras_raras(self):
        for tabla, columna, valor in (("epidemias", "id", "peste\n"), ("paises", "codigo", "CL\n"), ("causas_modernas", "cie10", "A15\n"),
                                      ("hereditarias", "mondo", "MONDO:0009061\n"), ("hereditarias", "omim", "21970²")):
            with self.subTest(tabla=tabla, columna=columna):
                self.setUp()
                self.cambiar(tabla, 0, columna, valor)
                self.assertHayError(f"{tabla}.csv fila 2: {columna} «{valor}»")

    def agregar(self, tabla, linea):
        with (self.datos / f"{tabla}.csv").open("a", encoding="utf-8", newline="") as f:
            f.write(linea + "\r\n")

    def test_una_coma_de_mas_se_dice_aunque_caiga_al_final(self):
        self.agregar("londres_muertes", "1666,12738,38,verificado,londres-owid,sobra")
        self.assertEqual(self.errores(), ["londres_muertes.csv fila 3: tiene 6 campos y deberían ser 5 (¿una coma sin comillas?)"])

    def test_una_fila_corta_se_dice_en_vez_de_reventar(self):
        for tabla in validacion_base.COLUMNAS:
            with self.subTest(tabla=tabla):
                self.setUp()
                self.agregar(tabla, "x,y")
                self.assertHayError(f"{tabla}.csv fila ", f"tiene 2 campos y deberían ser {len(validacion_base.COLUMNAS[tabla])}")
