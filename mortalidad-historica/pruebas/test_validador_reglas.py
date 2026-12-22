"""Cada regla de los validadores, una a una: una fila mala de datos inventados y el error que debe salir."""
from .apoyo import *  # noqa: F401,F403


class ReglasPorCampoTest(Plantilla):
    # (tabla, columna, valor malo, fragmento del error)
    CASOS = (
        ("paises", "codigo", "chl", "debe ser un ISO alfa-2 en mayúsculas"),
        ("paises", "nombre", " ", "falta el nombre"),
        ("causas_modernas", "id", "Tuberculosis", "debe ser minúsculas, dígitos y guion bajo"),
        ("causas_modernas", "nombre_eng", "", "faltan los nombres en español o en inglés"),
        ("causas_historicas", "termino", " ", "falta el término"),
        ("causas_historicas", "desde", "mil", "desde «mil» no es un año"),
        ("causas_historicas", "hasta", "fin", "hasta «fin» no es un año"),
        ("epidemias", "causa_id", "inventada", "no está en causas_modernas.csv"),
        ("epidemias", "regiones", "", "faltan las regiones"),
        ("epidemias", "muertes_min", "muchas", "no es un entero positivo"),
        ("epidemias", "muertes_max", "-3", "no es un entero positivo"),
        ("hitos_registro", "tipo", "notarial", "debe ser civil o parroquial"),
        ("hitos_registro", "desde", "ayer", "desde «ayer» no es un año"),
        ("londres_muertes", "anio", "x", "anio «x» no es un año"),
        ("londres_muertes", "muertes_viruela", "-1", "deben ser enteros no negativos"),
        ("inglaterra_tasas", "anio", "x", "anio «x» no es un año"),
    )

    def test_cada_regla_dice_su_error(self):
        for tabla, columna, malo, fragmento in self.CASOS:
            with self.subTest(tabla=tabla, columna=columna):
                ruta = self.datos / f"{tabla}.csv"
                original = ruta.read_text(encoding="utf-8")
                self.cambiar(tabla, 0, columna, malo)
                errores = [e for e in self.errores() if e.startswith(tabla)]
                self.assertTrue(any(fragmento in e for e in errores), errores)
                ruta.write_text(original, encoding="utf-8", newline="")

    def test_las_muertes_minimas_no_pasan_de_las_maximas(self):
        self.cambiar("epidemias", 0, "muertes_min", "10")
        self.cambiar("epidemias", 0, "muertes_max", "5")
        self.assertTrue(any("muertes_min es mayor que muertes_max" in e for e in self.errores()))

    def test_las_revisiones_piden_termino_y_causa(self):
        escribir(self.datos, "revisiones", [("spa", " ", "tuberculosis", "0" * 8, "correcto", "ana", "2026-01-01", "")])
        self.assertTrue(any("faltan el término o la causa" in e for e in self.errores()))

    def test_el_modelo_pide_una_fila_por_sexo_y_edad(self):
        escribir(self.datos, "modelo_logcuadratico", [("M", "0", "-1", "1", "0", "0")])
        self.assertTrue(any("debe haber una fila por sexo" in e for e in self.errores()))

    def test_la_esperanza_pide_edad_e_incertidumbre_completas(self):
        fila = ["CL", "1900", "1909", "T", "0", "30", "", "", "", "A", "verificado", "x"]
        for columna, valor, fragmento in (("edad", "joven", "debe ser un entero de 0 a 110"),
                                          ("incertidumbre_baja", "28", "van juntas o ninguna")):
            malo = list(fila)
            malo[validacion_base.COLUMNAS["esperanza_vida"].index(columna)] = valor
            escribir(self.datos, "esperanza_vida", [malo])
            self.assertTrue(any(fragmento in e for e in self.errores()), columna)
