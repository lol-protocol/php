"""main() de punta a punta: --conllu se construye a petición y no se guarda."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class ProgramaConllu(PruebaDelProyecto):
    def test_conllu_se_construye_a_peticion_y_no_toca_el_proyecto(self):
        antes, conllu = self.estado(), self.carpeta / "c.conllu"
        codigo, salida, error = ejecutar(self.carpeta, "--conllu", str(conllu))
        self.assertEqual((codigo, error), (0, ""))
        self.assertIn(f"{len(REAL['categorias'])} frases de ejemplo en CoNLL-U", salida)
        self.assertEqual(conllu.read_text(encoding="utf-8"), conllu_real())
        conllu.unlink()
        self.assertEqual(self.estado(), antes, "no regenera ni cambia nada más")

    def test_conllu_y_sqlite_sin_ruta_son_un_error(self):
        for bandera, que in (("--conllu", "del archivo CoNLL-U"), ("--sqlite", "de la base")):
            codigo, _, error = ejecutar(self.carpeta, bandera)
            self.assertEqual(codigo, 1, bandera)
            self.assertIn(f"{bandera} necesita la ruta {que}", error)

    def test_ya_no_se_guarda_el_conllu_y_uno_viejo_sobra(self):
        self.assertFalse((self.carpeta / "exportes" / "ejemplos.conllu").exists())
        (self.carpeta / "exportes" / "ejemplos.conllu").write_text("viejo", encoding="utf-8")
        error = self.fallo("--comprobar")
        self.assertIn("exportes/ejemplos.conllu (sobra)", error, "un clon con el archivo viejo se entera de que ya no va")
        self.regenerar()
        self.assertFalse((self.carpeta / "exportes" / "ejemplos.conllu").exists())


if __name__ == "__main__":
    unittest.main()
