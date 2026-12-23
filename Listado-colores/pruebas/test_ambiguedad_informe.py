"""Las bandas de ΔE y el texto del informe de ambigüedad."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class AmbiguedadInforme(unittest.TestCase):
    def test_bandas(self):
        for delta, esperada in ((0.0, "casi iguales"), (3.0, "casi iguales"), (3.01, "parecidos"), (8.0, "parecidos"),
                                (8.01, "distintos"), (80.0, "distintos")):
            self.assertEqual(ambiguedad.banda(delta), esperada, delta)

    def test_el_informe_escapa_las_barras_y_dice_cuando_no_hay_casos(self):
        filas = [fila_gazetteer("a|b", "es", "purple", PURPURA), fila_gazetteer("a|b", "es", "violet", VIOLETA)]
        texto = ambiguedad.informe(filas, [("es", "Español"), ("fr", "Francés")])
        self.assertIn("«a&#124;b»", texto)
        self.assertIn("## 2. Entre idiomas: la misma forma, otro color\n\nNo hay casos.", texto)
        self.assertTrue(texto.endswith("\n"))
        self.assertEqual(texto, ambiguedad.informe(filas, [("es", "Español"), ("fr", "Francés")]), "es determinista")

    def test_el_resumen_del_informe_coincide_con_sus_tablas(self):
        texto = (BASE["carpeta"] / "generado" / "ambiguedad.md").read_text(encoding="utf-8")
        resumen = {int(n): int(casos) for n, casos in re.findall(r"^\| (\d)\. [^|]+\| (\d+) \|", texto, flags=re.M)}
        self.assertEqual(sorted(resumen), [1, 2, 3, 4])
        secciones = re.split(r"^## (\d)\. ", texto, flags=re.M)[1:]
        for numero, cuerpo in zip(secciones[::2], secciones[1::2]):
            filas = [linea for linea in cuerpo.splitlines() if linea.startswith("| ")]
            esperadas = max(len(filas) - 1, 0)  # la primera es la cabecera
            self.assertEqual(esperadas, resumen[int(numero)], f"lista {numero}")
            if esperadas == 0:
                self.assertIn("No hay casos.", cuerpo)
        self.assertGreater(resumen[1], 0)
