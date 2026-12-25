"""Las cotas que evitan calcular casi todas las distancias al buscar el color CSS más cercano."""
import math
import random
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar()


class CercaniaConCota(unittest.TestCase):
    """calcular_cercanias deja de calcular los colores que no pueden ganar; el resultado tiene que ser el de calcularlos todos."""

    @staticmethod
    def por_fuerza_bruta(completa, anotada):
        referencias = sorted((f["nombre_ingles"], f["hex"], colorimetria.hex_a_lab(f["hex"])) for f in anotada)
        resultado = []
        for fila in completa:
            lab = colorimetria.hex_a_lab(fila["hex"])
            distancia, nombre, color = min((round(colorimetria.ciede2000(lab, rl), 9), rn, rh) for rn, rh, rl in referencias)
            resultado.append((nombre, distancia, gt.cercania_de(distancia, color == fila["hex"])))
        return resultado

    def test_la_cota_es_segura_para_toda_la_luminosidad(self):
        for décima in range(0, 1001):
            l_media = décima / 10
            s_l = 1 + 0.015 * (l_media - 50) ** 2 / (20 + (l_media - 50) ** 2) ** 0.5
            self.assertLess(s_l, cercania.COTA_SL, l_media)

    def test_las_cotas_nunca_superan_la_distancia(self):
        # Parejas de toda la gama sRGB y otras casi iguales, que es donde la cota queda más justa.
        azar = random.Random(2000)
        def lab_al_azar():
            return colorimetria.hex_a_lab(f"#{azar.randrange(1 << 24):06X}")
        for n in range(20000):
            uno = lab_al_azar()
            otro = lab_al_azar() if n % 2 else tuple(v + azar.gauss(0, 4) for v in uno)
            (l1, a1, b1), (l2, a2, b2) = uno, otro
            if not 0 <= l2 <= 100:
                continue
            rotacion = cercania.COTA_SIN_ROTACION if b1 >= 0 and b2 >= 0 else cercania.COTA_ROTACION
            s_c = 1 + cercania.COTA_SC * (math.hypot(a1, b1) + math.hypot(a2, b2))
            cota = ((l1 - l2) / cercania.COTA_SL) ** 2 + rotacion * ((a1 - a2) ** 2 + (b1 - b2) ** 2) / s_c ** 2
            self.assertLessEqual(math.sqrt(cota), colorimetria.ciede2000(uno, otro) + 1e-9, (uno, otro))

    def test_da_lo_mismo_que_calcular_las_148_en_una_muestra_con_extremos(self):
        completa = REAL["completa"][::97]  # unos 330 nombres repartidos
        completa += [{"nombre_ingles": "negro", "hex": "#000000", "curada": ""}, {"nombre_ingles": "blanco", "hex": "#FFFFFF", "curada": ""},
                     {"nombre_ingles": "gris", "hex": "#808080", "curada": ""}, {"nombre_ingles": "azul", "hex": "#0000FF", "curada": ""}]
        completa += [{"nombre_ingles": f["nombre_ingles"], "hex": f["hex"], "curada": ""} for f in REAL["anotada"]]  # los propios CSS: distancia 0
        self.assertEqual(gt.calcular_cercanias(completa, REAL["anotada"]), self.por_fuerza_bruta(completa, REAL["anotada"]))

    def test_la_cota_de_verdad_evita_calcular_la_mayoria_de_las_distancias(self):
        muestra = REAL["completa"][::97]
        llamadas = []
        original = colorimetria.ciede2000
        with mock.patch.object(colorimetria, "ciede2000", lambda a, b: llamadas.append(1) or original(a, b)):
            gt.calcular_cercanias(muestra, REAL["anotada"])
        por_nombre = len(llamadas) / len(muestra)
        self.assertLess(por_nombre, 148 / 5, f"{por_nombre:.0f} distancias por nombre: la poda no está funcionando")
        self.assertGreaterEqual(por_nombre, 1)

    def test_con_empate_gana_el_primero_por_nombre(self):
        anotada = [{"nombre_ingles": n, "hex": "#808080"} for n in ("grey", "gray")]
        self.assertEqual(gt.calcular_cercanias([{"nombre_ingles": "x", "hex": "#808081", "curada": ""}], anotada)[0][0], "gray")

    def test_un_solo_color_de_referencia(self):
        anotada = [{"nombre_ingles": "a", "hex": "#123456"}]
        self.assertEqual(gt.calcular_cercanias([{"nombre_ingles": "x", "hex": "#FEDCBA", "curada": ""}], anotada)[0][0], "a")

    def test_comprobar_recalcula_las_31935_distancias(self):
        # El tiempo no se prueba, pero sí que el archivo guardado coincide con el cálculo con cota (lo hace --comprobar).
        with (AQUI / "datos" / "nombres-completos.csv").open(encoding="utf-8", newline="") as archivo:
            guardado = {f["nombre_ingles"]: f for f in csv.DictReader(archivo)}
        muestra = REAL["completa"][::499]
        for fila, (css, distancia, cercania) in zip(muestra, gt.calcular_cercanias(muestra, REAL["anotada"])):
            g = guardado[fila["nombre_ingles"]]
            self.assertEqual((g["css_cercano"], g["delta_e"], g["cercania"]), (css, f"{distancia:.2f}", cercania))
