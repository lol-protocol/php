"""main() de punta a punta: el CHANGELOG, la versión del manifiesto, los marcadores del README y las referencias sin usar."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class ProgramaChangelogYReadme(PruebaDelProyecto):
    def poner_changelog(self, texto):
        """Un CHANGELOG propio: estas pruebas no dependen de lo que diga el real."""
        (self.carpeta / "CHANGELOG.md").write_text(texto, encoding="utf-8")

    def test_la_version_del_manifiesto_sale_del_changelog(self):
        self.poner_changelog("# Cambios\n\n## 1.0.0 - 2026-01-01\n\nPrimera.\n")
        self.regenerar()
        self.assertEqual(json.loads((self.carpeta / "exportes" / "manifiesto.json").read_text(encoding="utf-8"))["version"], "1.0.0")
        self.poner_changelog("# Cambios\n\n## 1.1.0 - 2026-02-01\n\nUn cambio.\n\n## 1.0.0 - 2026-01-01\n\nPrimera.\n")
        error = self.fallo("--comprobar")
        self.assertIn("No coinciden con los CSV: exportes/manifiesto.json.", error, "solo el manifiesto cambia con la versión")
        self.regenerar()
        self.assertEqual(json.loads((self.carpeta / "exportes" / "manifiesto.json").read_text(encoding="utf-8"))["version"], "1.1.0")
        self.comprobar_al_dia()

    def test_sin_changelog_es_un_error(self):
        (self.carpeta / "CHANGELOG.md").unlink()
        error = self.fallo("--comprobar")
        self.assertIn("CHANGELOG.md: no existe", error)

    def test_un_changelog_invalido_es_un_error_y_no_toca_nada(self):
        antes = self.estado()
        self.poner_changelog("# Cambios\n\n## 1.0 - 2026-01-01\n\nPrimera.\n")
        antes["CHANGELOG.md"] = (self.carpeta / "CHANGELOG.md").read_bytes()
        error = self.fallo()
        self.assertIn("Errores en los CSV", error)
        self.assertIn("CHANGELOG.md línea", error)
        self.assertSinCambios(antes)

    def test_un_csv_con_finales_de_linea_crlf_da_el_mismo_manifiesto(self):
        # Un checkout de Windows con autocrlf: las sumas se calculan sobre el texto con los finales de línea unificados.
        for nombre in ("colores.csv", "lexico-basico.csv"):
            ruta = self.ruta(nombre)
            ruta.write_bytes(ruta.read_bytes().replace(b"\n", b"\r\n"))
        codigo, salida, error = ejecutar(self.carpeta, "--comprobar")
        self.assertEqual((codigo, error), (0, ""), salida)

    def test_readme_sin_marcadores(self):
        self.reescribir("README.md", lambda t: t.replace(gt.INICIO, "<!-- otro -->"))
        error = self.fallo("--comprobar")
        self.assertIn("faltan los marcadores", error)

    def test_una_mencion_de_los_marcadores_en_la_prosa_no_cuenta(self):
        self.reescribir("README.md", lambda t: t.replace(gt.INICIO, "x " + gt.INICIO + " x", 1))
        error = self.fallo("--comprobar")
        self.assertIn("faltan los marcadores", error)

    def test_una_referencia_sin_usar_es_un_error(self):
        sin_uso = "zzz-sin-uso,libro,Una obra que nadie cita,,existencia\n"
        self.reescribir("referencias.csv", lambda t: t.rstrip("\n") + "\n" + sin_uso)
        error = self.fallo("--comprobar")
        self.assertIn("la referencia 'zzz-sin-uso' no la usa ningún otro CSV", error)


if __name__ == "__main__":
    unittest.main()
