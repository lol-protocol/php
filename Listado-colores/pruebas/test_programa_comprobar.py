"""main() de punta a punta: --comprobar, archivos editados, borrados o sobrantes."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class ProgramaComprobar(PruebaDelProyecto):
    def test_comprobar_pasa_con_todo_al_dia(self):
        codigo, salida, error = ejecutar(self.carpeta, "--comprobar")
        self.assertEqual((codigo, error), (0, ""))
        self.assertIn("OK: 148 colores anotados en 30 idiomas, 4292 significados traducidos", salida)
        self.assertIn("archivos generados al día", salida)

    def test_generar_no_cambia_nada_si_todo_estaba_al_dia(self):
        antes = self.estado()
        codigo, salida, _ = ejecutar(self.carpeta)
        self.assertEqual(codigo, 0)
        self.assertIn("Generados README.md, nombres-completos.csv, colores-por-idioma.md y 30 páginas en por-idioma/", salida)
        self.assertEqual(self.estado(), antes)

    def test_un_archivo_generado_editado_a_mano_hace_fallar_comprobar(self):
        def en_la_tabla(texto):  # del README solo es generada la tabla entre marcadores
            inicio = texto.index(gt.INICIO)
            n = texto.index("aliceblue", inicio)
            return texto[:n] + "aliceblux" + texto[n + len("aliceblue"):]

        def al_final(texto):  # en los demás, cualquier cambio; al final para no tocar la cabecera de un CSV
            return texto + "x"

        def en_el_ultimo_campo(texto):  # una fila nueva sería un error de campos; esto cambia una columna calculada
            return texto.rstrip("\n") + "x\n"

        for nombre, editar in (("README.md", en_la_tabla), ("colores-por-idioma.md", al_final), ("referencias.md", al_final),
                               ("ambiguedad.md", al_final), ("auditoria-nombres.md", al_final), ("categorias.md", al_final), ("cobertura.md", al_final), ("revisiones.md", al_final), ("exportes/manifiesto.json", al_final), ("nombres-completos.csv", en_el_ultimo_campo), ("por-idioma/es.md", al_final),
                               ("por-idioma/ja.md", al_final), ("exportes/colores.jsonl", al_final),
                               ("exportes/gazetteer.tsv", al_final), ("exportes/spacy/es.jsonl", al_final),
                               ("exportes/lexico-ud.tsv", al_final)):
            with self.subTest(nombre):
                codigo, _, error = self.ejecutar_con_cambio(nombre, editar, "--comprobar")
                self.assertEqual(codigo, 1)
                self.assertIn("No coinciden con los CSV", error)
                self.assertIn(nombre, error)

    def test_editar_el_readme_fuera_de_la_tabla_no_hace_fallar_comprobar(self):
        self.reescribir("README.md", lambda t: "Una línea nueva en la prosa.\n\n" + t)
        self.comprobar_al_dia()

    def test_un_archivo_generado_borrado_hace_fallar_comprobar(self):
        (self.carpeta / "generado" / "por-idioma" / "ko.md").unlink()
        error = self.fallo("--comprobar")
        self.assertIn("generado/por-idioma/ko.md", error)

    def test_un_archivo_sobrante_hace_fallar_comprobar_y_generar_lo_borra(self):
        for carpeta, nombre in (("generado/por-idioma", "xx.md"), ("exportes", "viejo.tsv")):
            (self.carpeta / carpeta / nombre).write_text("sobra", encoding="utf-8")
        error = self.fallo("--comprobar")
        self.assertIn("generado/por-idioma/xx.md (sobra)", error)
        self.assertIn("exportes/viejo.tsv (sobra)", error)
        self.regenerar()
        self.assertFalse((self.carpeta / "generado" / "por-idioma" / "xx.md").exists())
        self.assertFalse((self.carpeta / "exportes" / "viejo.tsv").exists())
        self.comprobar_al_dia()

    def test_un_archivo_sobrante_en_una_subcarpeta_de_exportes_tambien_se_detecta(self):
        (self.carpeta / "exportes" / "spacy" / "xx.jsonl").write_text("sobra", encoding="utf-8")
        (self.carpeta / "exportes" / "otra").mkdir()
        (self.carpeta / "exportes" / "otra" / "viejo.txt").write_text("sobra", encoding="utf-8")
        error = self.fallo("--comprobar")
        self.assertIn("exportes/spacy/xx.jsonl (sobra)", error)
        self.assertIn("exportes/otra/viejo.txt (sobra)", error)
        self.regenerar()
        self.assertFalse((self.carpeta / "exportes" / "spacy" / "xx.jsonl").exists())
        self.assertFalse((self.carpeta / "exportes" / "otra" / "viejo.txt").exists())
        self.comprobar_al_dia()

    def test_editar_un_csv_deja_los_archivos_desfasados_hasta_regenerar(self):
        self.reescribir("colores.csv", lambda t: t.replace("rojo", "rojísimo", 1))
        error = self.fallo("--comprobar")
        self.assertIn("No coinciden con los CSV", error)
        self.regenerar()
        self.comprobar_al_dia()

    def test_cambiar_un_csv_desfasa_el_manifiesto(self):
        self.reescribir("colores.csv", lambda t: t.replace("rojo", "rojísimo", 1))
        error = self.fallo("--comprobar")
        self.assertIn("exportes/manifiesto.json", error)


if __name__ == "__main__":
    unittest.main()
