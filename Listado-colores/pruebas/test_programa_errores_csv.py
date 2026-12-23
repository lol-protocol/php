"""main() de punta a punta: los CSV con errores salen con 1 y sin tocar nada."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class ProgramaErroresCsv(PruebaDelProyecto):
    def test_un_csv_con_errores_sale_con_1_sin_tocar_nada(self):
        antes = self.estado()
        self.reescribir("colores.csv", lambda t: t.replace("#F0F8FF", "#f0f8ff", 1))
        antes[Path("datos/colores.csv")] = (self.carpeta / "datos" / "colores.csv").read_bytes()
        codigo, salida, error = ejecutar(self.carpeta)
        self.assertEqual(codigo, 1)
        self.assertIn("Errores en los CSV", error)
        self.assertIn("colores.csv línea 2: hex inválido", error)
        self.assertEqual(salida, "")
        self.assertSinCambios(antes)

    def test_con_mas_de_30_errores_muestra_30_y_cuenta_el_resto(self):
        def vaciar(texto):
            lineas = texto.splitlines(keepends=True)
            for n in range(1, 36):  # 35 filas de datos
                campos = next(csv.reader([lineas[n]]))
                campos[2] = ""  # nombre_es
                salida = io.StringIO()
                csv.writer(salida, lineterminator="\n").writerow(campos)
                lineas[n] = salida.getvalue()
            return "".join(lineas)
        self.reescribir("colores.csv", vaciar)
        error = self.fallo("--comprobar")
        self.assertEqual(error.count("hay campos vacíos"), 30)
        self.assertIn("... y 5 errores más", error)

    def test_varios_csv_rotos_se_cuentan_todos_juntos(self):
        self.reescribir("lexico-basico.csv", lambda t: t.replace("concepto,", "concept,", 1))
        self.reescribir("categorias.csv", lambda t: t.replace("idioma,", "lang,", 1))
        lineas = (self.carpeta / "datos" / "evidencia.csv").read_text(encoding="utf-8").splitlines(keepends=True)
        lineas[3] = lineas[3].rstrip("\n") + ",sobra\n"
        (self.carpeta / "datos" / "evidencia.csv").write_text("".join(lineas), encoding="utf-8")
        codigo, salida, error = ejecutar(self.carpeta)
        self.assertEqual((codigo, salida), (1, ""))
        self.assertIn("No se pudieron leer los CSV", error)
        for esperado in ("lexico-basico.csv: cabecera inesperada", "categorias.csv: cabecera inesperada", "evidencia.csv"):
            self.assertIn(esperado, error)

    def test_cabecera_inesperada(self):
        self.reescribir("lexico-basico.csv", lambda t: t.replace("concepto,", "concept,", 1))
        error = self.fallo("--comprobar")
        self.assertIn("lexico-basico.csv: cabecera inesperada", error)

    def test_una_fila_con_mas_o_menos_campos_que_la_cabecera_es_un_error_en_cada_csv(self):
        # Antes, una fila corta rompía con un traceback en cuatro CSV y una larga se aceptaba en silencio en seis.
        for nombre, columnas in (("colores.csv", 34), ("significados-idiomas.csv", 4), ("lexico-basico.csv", 5),
                                 ("evidencia.csv", 5), ("significados-culturales.csv", 5), ("categorias.csv", 6), ("referencias.csv", 5),
                                 ("nombres-completos.csv", 6)):
            for variante in ("corta", "larga"):
                with self.subTest(nombre, variante=variante):
                    def tocar(texto):
                        lineas = texto.splitlines(keepends=True)
                        lineas[2] = lineas[2].split(",")[0] + "\n" if variante == "corta" else lineas[2].rstrip("\n") + ",sobra\n"
                        return "".join(lineas)

                    codigo, _, error = self.ejecutar_con_cambio(nombre, tocar, "--comprobar")
                    self.assertEqual(codigo, 1)
                    self.assertIn(f"{nombre} línea 3: debe tener {columnas} campos", error)

    def test_un_alias_con_otro_significado_sale_con_1(self):
        def cambiar(texto):
            frase = "Frescura, claridad, calma y comunicación; asociado a lo digital y moderno."
            self.assertEqual(texto.count(frase), 2, "aqua y cyan llevan el mismo texto")
            return texto.replace(frase, frase + " Y más.", 1)  # solo cambia la fila de aqua, la primera
        self.reescribir("colores.csv", cambiar)
        codigo, salida, error = ejecutar(self.carpeta)
        self.assertEqual((codigo, salida), (1, ""))
        self.assertIn("colores.csv: aqua y cyan tienen el mismo hex y deben tener los mismos significados en español", error)

    def test_si_la_autoprueba_de_color_falla_main_sale_con_1(self):
        with mock.patch.object(colorimetria, "VECTORES_SHARMA", [((50.0, 2.6772, -79.7751), (50.0, 0.0, -82.7485), 9.0)]):
            error = self.fallo("--comprobar")
        self.assertIn("CIEDE2000 no coincide con 1 vectores de Sharma et al.", error)


if __name__ == "__main__":
    unittest.main()
