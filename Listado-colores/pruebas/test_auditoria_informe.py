"""El texto de auditoria-nombres.md: casos vacíos, listas largas, barras y que esté al día."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class AuditoriaInforme(unittest.TestCase):
    def test_el_informe_dice_cuando_no_hay_casos_y_corta_las_listas_largas(self):
        sin_nada = auditoria.informe([fila_completa("Plain Blue", "#111111"), fila_completa("Sea Green", "#222222")])
        self.assertIn("## Duplicados al normalizar", sin_nada)
        self.assertEqual(sin_nada.count("No hay casos."), 2, "duplicados y hex repetidos")
        muchos = []
        for i in range(27):  # 27 grupos de duplicados, cada nombre con su propio hex
            muchos += [fila_completa(f"Nombre{i:02d}", f"#{2 * i:06X}"), fila_completa(f"Nómbre{i:02d}", f"#{2 * i + 1:06X}")]
        texto = auditoria.informe(muchos)
        self.assertEqual(texto.count("| ... y 2 más |"), 1, "solo la lista de duplicados pasa de 25")
        self.assertIn("«Nombre24», «Nómbre24»", texto)
        self.assertNotIn("«Nombre25», «Nómbre25»", texto)
        self.assertTrue(texto.endswith("\n"))
        self.assertEqual(texto, auditoria.informe(muchos), "es determinista")

    def test_el_informe_escapa_las_barras(self):
        texto = auditoria.informe([fila_completa("A|B", "#111111"), fila_completa("Plain Blue", "#222222")])
        self.assertIn("«A&#124;B»", texto)
        self.assertNotIn("A|B", texto)

    def test_el_informe_del_repositorio_esta_al_dia(self):
        # nombres-completos.csv real, sin recalcular las distancias: es el mismo texto que genera main().
        self.assertEqual(auditoria.informe(REAL["completa"]), (AQUI / "generado" / "auditoria-nombres.md").read_text(encoding="utf-8"))

    def test_el_informe_de_la_carpeta_reducida_cuenta_sus_nombres(self):
        texto = (BASE["carpeta"] / "generado" / "auditoria-nombres.md").read_text(encoding="utf-8")
        self.assertIn("Revisa automáticamente los 244 nombres", texto)
        self.assertIn("Hex distintos: 244 para 244 nombres.", texto)
