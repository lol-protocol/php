"""Pruebas de la geometría del mapa (listado/mapa/geometria.py)."""
import unittest

from listado.mapa.geometria import area, centro, simplificar
from listado.mapa.proyeccion import ANCHO, proyectar
from listado.mapa.trazados import PUNTOS, anillos_por_pais, filas_del_mapa, trazado


class Geometria(unittest.TestCase):
    def test_area_de_un_cuadrado_y_de_un_triangulo_sin_importar_el_sentido(self):
        cuadrado = [(0, 0), (4, 0), (4, 4), (0, 4)]
        self.assertEqual(area(cuadrado), 16)
        self.assertEqual(area(cuadrado[::-1]), 16)
        self.assertEqual(area([(0, 0), (4, 0), (0, 3)]), 6)

    def test_centro_es_el_de_la_caja_que_encierra_el_anillo(self):
        self.assertEqual(centro([(0, 0), (4, 0), (4, 2), (0, 2)]), (2, 1))

    def test_simplificar_quita_los_puntos_casi_alineados_y_conserva_los_extremos(self):
        recta = [(0, 0), (1, 0.01), (2, -0.01), (3, 0)]
        self.assertEqual(simplificar(recta, 0.1), [(0, 0), (3, 0)])
        esquina = [(0, 0), (5, 5), (10, 0)]
        self.assertEqual(simplificar(esquina, 0.1), esquina)
        self.assertEqual(simplificar([(0, 0), (1, 1)], 0.1), [(0, 0), (1, 1)])


def _rasgo(nombre, codigo, anillo):
    return {"properties": {"NAME": nombre, "ISO_A2_EH": codigo}, "geometry": {"type": "Polygon", "coordinates": [anillo]}}


class Proyeccion(unittest.TestCase):
    def test_el_origen_cae_en_el_centro_del_lienzo_y_el_hemisferio_norte_arriba(self):
        self.assertEqual(proyectar(0, 0), (ANCHO / 2, 0))
        _, y_norte = proyectar(0, 60)
        _, y_sur = proyectar(0, -60)
        self.assertLess(y_norte, 0)
        self.assertAlmostEqual(y_norte, -y_sur)

    def test_los_bordes_este_y_oeste_son_simetricos(self):
        este, oeste = proyectar(180, 0)[0], proyectar(-180, 0)[0]
        self.assertAlmostEqual(este + oeste, ANCHO)


class Trazados(unittest.TestCase):
    def test_agrupa_por_pais_une_las_zonas_y_deja_los_ajenos_bajo_vacio(self):
        anillo = [(0, 0), (1, 0), (1, 1), (0, 1), (0, 0)]
        datos = {"features": [_rasgo("Somalia", "SO", anillo), _rasgo("Somaliland", "-99", anillo),
                              _rasgo("Antarctica", "AQ", anillo), _rasgo("Otro", "ZZ", anillo)]}
        anillos = anillos_por_pais(datos, {"SO"})
        self.assertEqual({k: len(v) for k, v in anillos.items()}, {"SO": 2, "": 1})

    def test_una_isla_mas_chica_que_un_punto_se_omite_salvo_que_sea_la_mayor(self):
        grande = [(0, 0), (10, 0), (10, 10), (0, 10), (0, 0)]
        isla = [(20, 20), (21, 20), (20.5, 20.38), (20, 20)]  # triángulo de área 0,19: sobrevive a la simplificación
        self.assertEqual(trazado([grande, isla], grande).count("M"), 1)
        self.assertEqual(trazado([isla], isla).count("M"), 1)

    def test_las_filas_incluyen_los_paises_sin_poligono_propio(self):
        anillo = [(0, 0), (10, 0), (10, 10), (0, 10), (0, 0)]
        filas = filas_del_mapa({"AA": [anillo]})
        self.assertEqual([f[0] for f in filas], ["AA", *PUNTOS])
        self.assertTrue(all(f[1] == "" for f in filas[1:]))
