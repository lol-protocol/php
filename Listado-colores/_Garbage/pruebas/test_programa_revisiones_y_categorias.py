"""main() de punta a punta: revisiones.csv y categorias.csv (avisos, errores y desfases)."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class ProgramaRevisionesYCategorias(PruebaDelProyecto):
    def test_las_revisiones_que_atender_se_avisan_por_stderr_sin_fallar(self):
        fila = "es,nombres,nocolor,correcto,Ana,2026-10-23,0123abcd,\n"
        self.reescribir("revisiones.csv", lambda t: t + fila)
        codigo, salida, error = ejecutar(self.carpeta)
        self.assertEqual(codigo, 0, "una revisión huérfana no rompe la generación")
        self.assertIn("Revisiones que atender (1 huérfana(s)): ver revisiones.md.", error)
        self.assertNotIn("Revisiones que atender", salida)
        codigo, _, error = ejecutar(self.carpeta, "--comprobar")
        self.assertEqual(codigo, 0)
        self.assertIn("1 huérfana(s)", error, "también al comprobar, que es lo que corre la CI")

    def test_sin_revisiones_que_atender_no_avisa(self):
        self.assertEqual(ejecutar(self.carpeta, "--comprobar")[2], "")

    def test_un_categorias_csv_con_errores_sale_con_1_sin_tocar_nada(self):
        antes = self.estado()
        self.reescribir("categorias.csv", lambda t: t.replace(",ADJ,aqua,", ",ADV,aqua,", 1))
        antes[Path("datos/categorias.csv")] = (self.carpeta / "datos" / "categorias.csv").read_bytes()
        codigo, salida, error = ejecutar(self.carpeta)
        self.assertEqual(codigo, 1)
        self.assertIn("Errores en los CSV", error)
        self.assertIn("categorias.csv línea 2: categoría desconocida 'ADV'", error)
        self.assertEqual((salida, self.estado()), ("", antes))

    def test_un_revisiones_csv_con_errores_sale_con_1_sin_tocar_nada(self):
        antes = self.estado()
        self.reescribir("revisiones.csv", lambda t: t + "es,nombres,aliceblue,quizá,Ana,2026-10-23,0123abcd,\n")
        antes[Path("datos/revisiones.csv")] = (self.carpeta / "datos" / "revisiones.csv").read_bytes()
        codigo, salida, error = ejecutar(self.carpeta)
        self.assertEqual(codigo, 1)
        self.assertIn("revisiones.csv línea 2: veredicto desconocido 'quizá'", error)
        self.assertEqual((salida, self.estado()), ("", antes))

    def test_una_revision_nueva_cambia_el_informe_y_no_el_manifiesto(self):
        manifiesto_antes = (self.carpeta / "exportes" / "manifiesto.json").read_text(encoding="utf-8")
        self.reescribir("revisiones.csv", lambda t: t + f"es,nombres,aliceblue,correcto,Ana,2026-10-23,{huellas_reales()[('es', 'nombres')]['aliceblue']},\n")
        error = self.fallo("--comprobar")
        self.assertIn("revisiones.md", error)
        self.assertNotIn("manifiesto.json", error, "el registro de revisiones no es parte de los datos del manifiesto")
        self.regenerar()
        self.assertIn("| Español (`es`) | 1 de 148 |", (self.carpeta / "generado" / "revisiones.md").read_text(encoding="utf-8"))
        self.assertEqual((self.carpeta / "exportes" / "manifiesto.json").read_text(encoding="utf-8"), manifiesto_antes)
        self.assertEqual(ejecutar(self.carpeta, "--visor", str(self.carpeta / "v.html"))[0], 0)  # el visor no depende de las revisiones
        self.assertEqual((self.carpeta / "v.html").read_text(encoding="utf-8"), visor_real())
        self.comprobar_al_dia()

    def test_editar_categorias_csv_deja_categorias_md_desfasado_hasta_regenerar(self):
        self.reescribir("categorias.csv", lambda t: t.replace("She painted the bathroom walls aqua.",
                                                              "She painted the walls aqua.", 1))
        error = self.fallo("--comprobar")
        for archivo in ("categorias.md", "exportes/colores.jsonl", "exportes/manifiesto.json"):  # el gazetteer no lleva las frases
            self.assertIn(archivo, error)
        self.assertNotIn("gazetteer.tsv", error)
        self.regenerar()
        self.assertIn("She painted the walls aqua.", (self.carpeta / "generado" / "categorias.md").read_text(encoding="utf-8"))
        self.comprobar_al_dia()


if __name__ == "__main__":
    unittest.main()
