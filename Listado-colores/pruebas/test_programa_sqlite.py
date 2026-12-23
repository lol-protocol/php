"""main() de punta a punta: --sqlite."""
from .apoyo import *  # noqa: F401,F403


def setUpModule():
    preparar_base()


class ProgramaSqlite(PruebaDelProyecto):
    def test_sqlite_construye_la_base_y_no_regenera_nada(self):
        antes = self.estado()
        ruta = self.carpeta / "datos.db"
        for _ in range(2):  # la segunda vez la base ya existe y se reemplaza
            codigo, salida, error = ejecutar(self.carpeta, "--sqlite", str(ruta))
            self.assertEqual((codigo, error), (0, ""))
        self.assertIn("Base SQLite en", salida)
        conexion = sqlite3.connect(ruta)
        self.addCleanup(conexion.close)
        cuenta = lambda tabla: conexion.execute(f"SELECT count(*) FROM {tabla}").fetchone()[0]
        self.assertEqual({t: cuenta(t) for t in ("colores", "nombres", "significados", "evidencia", "referencias", "lexico")},
                         {"colores": 148, "nombres": 148 * 30, "significados": 148 * 30, "evidencia": 148,
                          "referencias": len(REAL["referencias"]), "lexico": len(REAL["lexico"])})
        self.assertEqual(cuenta("culturales"), len(REAL["culturales"]))
        self.assertEqual(cuenta("categorias"), len(REAL["categorias"]))
        self.assertEqual(conexion.execute(
            "SELECT categoria, ocurrencia FROM categorias WHERE forma = 'lima' AND idioma = 'es' ORDER BY categoria").fetchall(),
            [("ADJ", "lima"), ("NOUN", "lima"), ("VERB", "lima")])
        self.assertEqual(cuenta("nombres_completos"), len((self.carpeta / "datos" / "nombres-completos.csv").read_text(encoding="utf-8").splitlines()) - 1)
        japones = next(f for f in REAL["significados"] if f["idioma"] == "ja" and f["nombre_ingles"] == "crimson")
        consulta = ("SELECT s.psicologico FROM nombres n JOIN significados s USING (color_id, idioma) "
                    "WHERE n.color_id = 'crimson' AND n.idioma = 'ja'")
        self.assertEqual(conexion.execute(consulta).fetchone()[0], japones["significado_psicologico"])
        # Buscar sin tildes ni mayúsculas: la forma normalizada encuentra «marrón» y «alice blue».
        self.assertIn(("marrón",), conexion.execute(
            "SELECT forma FROM lexico WHERE forma_normalizada = 'marron' AND idioma = 'es'").fetchall())
        self.assertEqual(conexion.execute(
            "SELECT nombre FROM nombres WHERE nombre_normalizado = 'alice blue' AND idioma = 'en'").fetchall(), [("alice blue",)])
        self.assertEqual(conexion.execute(
            "SELECT nombre, nombre_normalizado FROM nombres WHERE color_id = 'crimson' AND idioma = 'es'").fetchall(),
            [("carmesí", "carmesi")])
        conexion.close()
        ruta.unlink()
        self.assertEqual(self.estado(), antes)

    def test_sqlite_sin_ruta(self):
        error = self.fallo("--sqlite")
        self.assertIn("--sqlite necesita la ruta de la base", error)

    def test_comprobar_falla_si_la_base_no_coincide_con_los_csv(self):
        # comprobar_sqlite() busca construir_sqlite en el módulo donde vive (exportes_sqlite), no en la fachada exportes.
        original = exportes_sqlite.construir_sqlite
        for tabla in ("lexico", "categorias"):
            def con_una_fila_menos(ruta, datos):
                conexion = original(ruta, datos)
                conexion.execute(f"DELETE FROM {tabla} WHERE rowid = (SELECT min(rowid) FROM {tabla})")
                return conexion

            with self.subTest(tabla), mock.patch.object(exportes_sqlite, "construir_sqlite", con_una_fila_menos):
                codigo, _, error = ejecutar(self.carpeta, "--comprobar")
                self.assertEqual(codigo, 1)
                self.assertIn("La base SQLite no coincide con los CSV", error)
                esperadas = len(REAL[tabla])
                self.assertIn(f"{tabla}: {esperadas - 1} filas, se esperaban {esperadas}", error)


if __name__ == "__main__":
    unittest.main()
