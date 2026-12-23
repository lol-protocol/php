"""El validador de datos/ con datos inventados: países, Londres y esperanza de vida."""
from .apoyo import *  # noqa: F401,F403


class ValidadorPaisesYLondresTest(Plantilla):
    def test_region_de_un_pais(self):
        self.cambiar("paises", 0, "region", "Atlantida")
        self.assertHayError("region «Atlantida»")

    def test_pais_repetido(self):
        escribir(self.datos, "paises", [("CL", "Chile", "América"), ("CL", "Chile otra vez", "América")])
        self.assertHayError("repetido")

    def test_epidemia_con_pais_que_no_existe(self):
        self.cambiar("epidemias", 0, "paises", "ZZ")
        self.assertHayError("«ZZ» no está en paises.csv")

    def test_epidemia_con_pais_de_otra_region(self):
        self.cambiar("epidemias", 0, "paises", "CL")  # Chile es de América y la epidemia, de Europa y Asia
        self.assertHayError("que no está entre las regiones")

    def test_hito_con_pais_que_no_existe(self):
        self.cambiar("hitos_registro", 0, "codigo", "ZZ")
        self.assertHayError("no está en paises.csv")

    def test_esperanza_con_pais_que_no_existe(self):
        escribir(self.datos, "esperanza_vida", [["ZZ", "1900", "1909", "T", "0", "30.0", "", "", "", "C", "borrador", ""]])
        self.assertHayError("«ZZ»")

    def test_londres_viruela_no_supera_el_total(self):
        self.cambiar("londres_muertes", 0, "muertes_viruela", "99999")
        self.assertHayError("superan")

    def test_londres_anio_repetido(self):
        escribir(self.datos, "londres_muertes", [("1665", "10", "1", "verificado", "x"), ("1665", "11", "1", "verificado", "x")])
        self.assertHayError("repetido")

    def test_inglaterra_anio_repetido_o_desordenado(self):
        escribir(self.datos, "inglaterra_tasas", [("1546", "37", "31", "verificado", "x"), ("1541", "39", "29", "verificado", "x")])
        self.assertHayError("fuera de orden")
        escribir(self.datos, "inglaterra_tasas", [("1541", "39", "29", "verificado", "x"), ("1541", "38", "30", "verificado", "x")])
        self.assertHayError("fuera de orden")

    def test_inglaterra_tasa_fuera_de_rango(self):
        self.cambiar("inglaterra_tasas", 0, "mortalidad", "290")
        self.assertHayError("mortalidad", "tasa por mil")

    def test_inglaterra_verificado_exige_fuente(self):
        self.cambiar("inglaterra_tasas", 0, "fuente", "")
        self.assertHayError("verificado")

    def test_londres_verificado_exige_fuente(self):
        self.cambiar("londres_muertes", 0, "fuente", "")
        self.assertHayError("necesita su fuente")


class EsperanzaDeVidaTest(Plantilla):
    FILA = ["CL", "1900", "1909", "T", "20", "38.5", "0.62", "36.0", "41.0", "B", "borrador", ""]

    def probar(self, **cambios):
        fila = list(self.FILA)
        for columna, valor in cambios.items():
            fila[validacion_base.COLUMNAS["esperanza_vida"].index(columna)] = valor
        escribir(self.datos, "esperanza_vida", [fila])
        return self.errores()

    def test_fila_valida(self):
        self.assertEqual(self.probar(), [])

    def test_region_valida(self):
        self.assertEqual(self.probar(codigo="R:Europa"), [])
        self.assertTrue(self.probar(codigo="R:Marte"))

    def test_esperanza_fuera_de_la_banda(self):
        self.assertHayError("entre incertidumbre", errores=self.probar(esperanza_restante="50"))

    def test_esperanza_que_no_es_un_numero_no_vale(self):
        for malo in ("nan", "inf", "-1", "121", "mucho"):
            self.assertHayError("esperanza_restante", "0 a 120", errores=self.probar(esperanza_restante=malo), msg=malo)

    def test_supervivencia_es_una_probabilidad(self):
        self.assertHayError("0 a 1", errores=self.probar(supervivencia_hasta_edad="62"))

    def test_sexo_y_calidad(self):
        self.assertTrue(self.probar(sexo="X"))
        self.assertTrue(self.probar(calidad="Z"))

    def test_periodo_abierto_no_vale(self):
        self.assertHayError("falta hasta", errores=self.probar(hasta=""))

    def test_fila_repetida(self):
        escribir(self.datos, "esperanza_vida", [self.FILA, self.FILA])
        self.assertHayError("repetido")
