"""La colorimetría (CIEDE2000) y la estructura de los módulos del generador."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class Colorimetria(unittest.TestCase):
    def test_los_16_vectores_de_sharma_coinciden(self):
        self.assertEqual(len(colorimetria.VECTORES_SHARMA), 16)
        self.assertEqual(colorimetria.autoprueba(), [])

    def test_la_autoprueba_detecta_un_vector_que_no_coincide(self):
        lab1, lab2, esperado = colorimetria.VECTORES_SHARMA[0]
        with mock.patch.object(colorimetria, "VECTORES_SHARMA", [(lab1, lab2, esperado + 0.01)]):
            fallos = colorimetria.autoprueba()
        self.assertEqual(len(fallos), 1)
        self.assertEqual(fallos[0][:3], (lab1, lab2, esperado + 0.01))

    def test_hex_a_lab_en_los_extremos_y_los_primarios(self):
        for color, esperado in (("#000000", (0, 0, 0)), ("#FFFFFF", (100, 0, 0)),
                                ("#FF0000", (53.24, 80.09, 67.20)), ("#0000FF", (32.30, 79.19, -107.86))):
            for obtenido, previsto in zip(colorimetria.hex_a_lab(color), esperado):
                self.assertAlmostEqual(obtenido, previsto, delta=0.05, msg=color)

    def test_la_distancia_es_cero_consigo_misma_y_simetrica(self):
        rojo, azul, gris = (colorimetria.hex_a_lab(h) for h in ("#FF0000", "#0000FF", "#808080"))
        self.assertEqual(colorimetria.ciede2000(rojo, rojo), 0)
        for a, b in ((rojo, azul), (rojo, gris), (azul, gris)):
            self.assertAlmostEqual(colorimetria.ciede2000(a, b), colorimetria.ciede2000(b, a), places=9)

    def test_negro_y_blanco_estan_a_100(self):
        distancia = colorimetria.ciede2000(colorimetria.hex_a_lab("#000000"), colorimetria.hex_a_lab("#FFFFFF"))
        self.assertAlmostEqual(distancia, 100, delta=0.01)


class Rutas(unittest.TestCase):
    def test_las_pruebas_parchean_todas_las_rutas_del_generador(self):
        # Si generar-tabla.py gana una ruta y rutas_para() no la lista, main() escribiría en la carpeta real del proyecto.
        del_modulo = {nombre for nombre, valor in vars(gt).items() if nombre.isupper() and isinstance(valor, Path)}
        self.assertEqual(del_modulo, set(rutas_para(Path("/x"))))


class Codigo(unittest.TestCase):
    def test_los_py_no_llevan_caracteres_invisibles_literales(self):
        # Un guion blando, un espacio de ancho cero o un BOM dentro del código no se ven al leerlo y un editor
        # puede quitarlos sin avisar: se escriben como \uXXXX.
        for ruta in sorted(AQUI.glob("*.py")):
            for n, linea in enumerate(ruta.read_text(encoding="utf-8").splitlines(), start=1):
                invisibles = [c for c in linea if unicodedata.category(c) in ("Cf", "Zs") and c != " "]
                self.assertEqual(invisibles, [], f"{ruta.name} línea {n}")
