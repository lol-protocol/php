"""El validador de datos/ con datos inventados: catálogos."""
from .apoyo import *  # noqa: F401,F403


class ValidadorTest(Plantilla):
    def test_datos_validos(self):
        self.assertEqual(self.errores(), [])

    def test_columnas_incorrectas(self):
        (self.datos / "hitos_registro.csv").write_text("codigo,tipo\nCL,civil\n", encoding="utf-8")
        self.assertTrue(any("las columnas deberían ser" in e for e in self.errores()))

    def test_un_csv_con_otras_columnas_se_dice_y_no_rompe_a_los_demas(self):
        for nombre in validacion_base.COLUMNAS:
            with self.subTest(nombre):
                (self.datos / f"{nombre}.csv").write_text("otra\nx\n", encoding="utf-8")
                errores = self.errores()
                self.assertTrue(any(e.startswith(nombre) and "las columnas deberían ser" in e for e in errores), errores)
                escribir(self.datos, nombre, [])

    def test_idioma_de_dos_letras_no_vale(self):
        self.cambiar("causas_historicas", 0, "idioma", "es")
        self.assertTrue(any("ISO 639-3" in e for e in self.errores()))

    def test_un_termino_en_otra_escritura_es_un_error(self):
        self.cambiar("causas_historicas", 0, "termino", "чахотка")   # cirílico en una fila de español
        self.assertTrue(any("escritura de su idioma" in e for e in self.errores()))

    def test_causa_inexistente(self):
        self.cambiar("causas_historicas", 0, "causa_id", "peste_inventada")
        self.assertTrue(any("no está en causas_modernas.csv" in e for e in self.errores()))

    def test_verificado_exige_fuente(self):
        self.cambiar("causas_historicas", 0, "estado", "verificado")
        self.assertTrue(any("necesita su fuente" in e for e in self.errores()))
        self.cambiar("causas_historicas", 0, "fuente", "Farr, 1839")
        self.assertEqual(self.errores(), [])

    def test_termino_repetido_con_la_misma_causa(self):
        escribir(self.datos, "causas_historicas", [
            ("tisis", "spa", "tuberculosis", "alta", "", "", "", "borrador", ""),
            ("Tisis", "spa", "tuberculosis", "media", "", "", "", "borrador", ""),
        ])
        self.assertTrue(any("con la misma causa ya está" in e for e in self.errores()))

    def test_anios_en_desorden(self):
        self.cambiar("epidemias", 0, "desde", "1400")
        self.assertTrue(any("posterior a hasta" in e for e in self.errores()))

    def test_region_inexistente(self):
        self.cambiar("epidemias", 0, "regiones", "Europa;Atlantida")
        self.assertTrue(any("Atlantida" in e for e in self.errores()))

    def test_muertes_van_juntas(self):
        self.cambiar("epidemias", 0, "muertes_min", "100")
        self.assertTrue(any("van juntas" in e for e in self.errores()))

    def test_cie10_mal_formado(self):
        self.cambiar("causas_modernas", 0, "cie10", "A15;tb")
        self.assertTrue(any("cie10 «tb»" in e for e in self.errores()))

    def test_omim_de_seis_digitos(self):
        self.cambiar("hereditarias", 0, "omim", "123")
        self.assertTrue(any("omim" in e for e in self.errores()))

    def test_mondo_con_forma_valida(self):
        self.cambiar("hereditarias", 0, "mondo", "MONDO:12")
        self.assertTrue(any("mondo" in e for e in self.errores()))

    def test_un_omim_sin_su_mondo_no_esta_verificado(self):
        self.cambiar("hereditarias", 0, "mondo", "")
        self.assertTrue(any("sin su término MONDO" in e for e in self.errores()))

    def test_hereditaria_exige_donde_es_mas_frecuente(self):
        self.cambiar("hereditarias", 0, "frecuencia_mayor_en", "")
        self.assertTrue(any("frecuencia_mayor_en" in e for e in self.errores()))
