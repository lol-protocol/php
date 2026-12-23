"""main() de punta a punta: categorias.csv (errores y desfases)."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class ProgramaCategorias(PruebaDelProyecto):
    def test_un_categorias_csv_con_errores_sale_con_1_sin_tocar_nada(self):
        antes = self.estado()
        self.reescribir("categorias.csv", lambda t: t.replace(",ADJ,aqua,", ",ADV,aqua,", 1))
        antes[Path("datos/categorias.csv")] = (self.carpeta / "datos" / "categorias.csv").read_bytes()
        codigo, salida, error = ejecutar(self.carpeta)
        self.assertEqual(codigo, 1)
        self.assertIn("Errores en los CSV", error)
        self.assertIn("categorias.csv línea 2: categoría desconocida 'ADV'", error)
        self.assertEqual((salida, self.estado()), ("", antes))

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
