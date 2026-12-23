"""El CHANGELOG: cabeceras, versiones y fechas."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class Changelog(unittest.TestCase):
    VALIDO = ("# Título\n\nTexto.\n\n## 1.2.0 - 2026-03-01\n\nAlgo.\n\n## 1.1.0 - 2026-02-01\n\nOtra cosa.\n\n"
              "## 1.0.0 - 2026-01-01\n\nPrimera.\n")

    def leer(self, texto):
        errores = []
        return manifiesto.leer_changelog(texto, errores), errores

    def test_devuelve_la_primera_entrada(self):
        self.assertEqual(self.leer(self.VALIDO), ("1.2.0", []))

    def test_las_versiones_se_comparan_como_numeros(self):
        texto = "## 1.10.0 - 2026-02-01\n\nUna.\n\n## 1.9.0 - 2026-01-01\n\nOtra.\n"
        self.assertEqual(self.leer(texto), ("1.10.0", []))

    def test_el_changelog_real_es_valido_y_su_version_es_la_del_manifiesto(self):
        version, errores = self.leer((AQUI / "CHANGELOG.md").read_text(encoding="utf-8"))
        self.assertEqual(errores, [])
        self.assertEqual(version, json.loads((AQUI / "exportes" / "manifiesto.json").read_text(encoding="utf-8"))["version"])

    def test_sin_entradas(self):
        self.assertEqual(self.leer("# Solo un título\n\nTexto.\n"), (None, ["CHANGELOG.md: no hay ninguna entrada «## X.Y.Z - AAAA-MM-DD»"]))

    def test_encabezados_mal_formados(self):
        for encabezado in ("## 1.0 - 2026-01-01", "## v1.0.0 - 2026-01-01", "## 1.0.0 – 2026-01-01", "## 01.0.0 - 2026-01-01",
                           "## 1.0.0 - 2026-1-1", "## Otra cosa"):
            version, errores = self.leer(f"{encabezado}\n\nTexto.\n")
            self.assertEqual(version, None, encabezado)
            self.assertTrue(any("el encabezado debe ser" in e for e in errores), (encabezado, errores))

    def test_fecha_que_no_existe(self):
        version, errores = self.leer("## 1.0.0 - 2026-02-30\n\nTexto.\n")
        self.assertEqual(version, None)
        self.assertTrue(any("fecha que no existe" in e for e in errores), errores)

    def test_las_versiones_deben_bajar(self):
        for arriba, abajo in (("1.0.0", "1.0.0"), ("1.0.0", "1.1.0"), ("1.9.0", "1.10.0")):
            _, errores = self.leer(f"## {arriba} - 2026-02-01\n\nUna.\n\n## {abajo} - 2026-01-01\n\nOtra.\n")
            self.assertTrue(any("las versiones deben bajar" in e for e in errores), (arriba, abajo, errores))

    def test_las_fechas_no_pueden_subir(self):
        _, errores = self.leer("## 1.1.0 - 2026-01-01\n\nUna.\n\n## 1.0.0 - 2026-02-01\n\nOtra.\n")
        self.assertTrue(any("las fechas no pueden subir" in e for e in errores), errores)
        _, errores = self.leer("## 1.1.0 - 2026-01-01\n\nUna.\n\n## 1.0.0 - 2026-01-01\n\nOtra.\n")
        self.assertEqual(errores, [], "el mismo día es válido")

    def test_una_entrada_sin_texto(self):
        _, errores = self.leer("## 1.1.0 - 2026-02-01\n\n## 1.0.0 - 2026-01-01\n\nOtra.\n")
        self.assertEqual(len(errores), 1)
        self.assertIn("línea 1: la entrada 1.1.0 no dice qué cambió", errores[0])
