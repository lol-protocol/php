"""Pruebas del bloque «Resumen» del README (listado/tablas/resumen.py)."""
import unittest

from listado.tablas.resumen import FIN_RESUMEN, INICIO_RESUMEN, enumeracion, readme_con_resumen, resumen_md
from pruebas.ayudas import rutas_temporales


def _registro(**cambios):
    base = {"n": "Pais", "t": "estado", "io": 3, "cpi": 50, "ip": 3, "ipl": 3, "xg": False, "xp": False}
    return {**base, **cambios}


class ResumenDelReadme(unittest.TestCase):
    def test_reemplaza_solo_lo_que_hay_entre_las_marcas(self):
        ruta = rutas_temporales(self).raiz / "README.md"
        ruta.write_text(f"antes\n{INICIO_RESUMEN}\nviejo\n{FIN_RESUMEN}\ndespues\n", encoding="utf-8")
        self.assertEqual(readme_con_resumen("nuevo", ruta), f"antes\n{INICIO_RESUMEN}\nnuevo\n{FIN_RESUMEN}\ndespues\n")

    def test_sin_las_marcas_se_detiene(self):
        ruta = rutas_temporales(self).raiz / "README.md"
        ruta.write_text("sin marcas\n", encoding="utf-8")
        with self.assertRaises(SystemExit):
            readme_con_resumen("nuevo", ruta)

    def test_la_lista_de_paises_dice_e_antes_del_sonido_i(self):
        self.assertEqual(enumeracion(["Irán", "Cuba"]), "Cuba e Irán")
        self.assertEqual(enumeracion(["Yemen", "Irán", "Cuba"]), "Cuba, Irán y Yemen")
        self.assertEqual((enumeracion(["Haití"]), enumeracion([])), ("Haití", ""))

    def test_resumen_cuenta_tipos_excluidos_y_une_los_nombres_con_y(self):
        registros = [_registro(n="Beta", xg=True), _registro(n="Alfa", xg=True, t="territorio"), _registro(n="Gamma")]
        texto = resumen_md(registros, {"L1": 1, "L2": 5})
        self.assertIn("3 (2 estados, 1 territorios y 0 entidades disputadas)", texto)
        self.assertIn(": 2: Alfa y Beta.", texto)
        self.assertIn("**Lenguas por nivel:** 5: 1, 4: 0, 3: 0, 2: 0, 1: 1.", texto)
