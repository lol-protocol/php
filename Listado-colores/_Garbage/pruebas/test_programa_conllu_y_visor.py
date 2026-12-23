"""main() de punta a punta: --conllu y --visor se construyen a petición y no se guardan."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class ProgramaConlluYVisor(PruebaDelProyecto):
    def test_conllu_y_visor_se_construyen_a_peticion_y_no_tocan_el_proyecto(self):
        antes = self.estado()
        conllu, visor = self.carpeta / "c.conllu", self.carpeta / "v.html"
        antes_con_las_dos = {**antes, Path("c.conllu"): None, Path("v.html"): None}
        codigo, salida, error = ejecutar(self.carpeta, "--conllu", str(conllu))
        self.assertEqual((codigo, error), (0, ""))
        self.assertIn(f"{len(REAL['categorias'])} frases de ejemplo en CoNLL-U", salida)
        self.assertEqual(conllu.read_text(encoding="utf-8"), conllu_real())
        codigo, salida, error = ejecutar(self.carpeta, "--visor", str(visor))
        self.assertEqual((codigo, error), (0, ""))
        self.assertIn("Visor de revisión en", salida)
        self.assertEqual(visor.read_text(encoding="utf-8"), visor_real())
        despues = {k: v for k, v in self.estado().items() if k.name not in ("c.conllu", "v.html")}
        self.assertEqual(despues, antes, "no regeneran ni cambian nada más")
        self.assertEqual(set(self.estado()), set(antes_con_las_dos))

    def test_conllu_y_visor_sin_ruta_es_un_error(self):
        for bandera, que in (("--conllu", "del archivo CoNLL-U"), ("--visor", "del archivo HTML"), ("--sqlite", "de la base")):
            codigo, _, error = ejecutar(self.carpeta, bandera)
            self.assertEqual(codigo, 1, bandera)
            self.assertIn(f"{bandera} necesita la ruta {que}", error)

    def test_ya_no_se_guardan_el_conllu_ni_el_visor_y_uno_viejo_sobra(self):
        self.assertFalse((self.carpeta / "exportes" / "ejemplos.conllu").exists())
        self.assertFalse((self.carpeta / "visor-revision.html").exists())
        (self.carpeta / "exportes" / "ejemplos.conllu").write_text("viejo", encoding="utf-8")
        error = self.fallo("--comprobar")
        self.assertIn("exportes/ejemplos.conllu (sobra)", error, "un clon con el archivo viejo se entera de que ya no va")
        self.regenerar()
        self.assertFalse((self.carpeta / "exportes" / "ejemplos.conllu").exists())


if __name__ == "__main__":
    unittest.main()
