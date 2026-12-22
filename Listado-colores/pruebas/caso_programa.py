"""La base de las pruebas de main(): una copia temporal del proyecto reducido y ayudantes para romperla y volver a correrlo."""
from .proyecto import *  # noqa: F401,F403


class PruebaDelProyecto(unittest.TestCase):
    """Base de las pruebas de main(): cada una trabaja en una copia temporal del proyecto reducido (`self.carpeta`)."""

    def setUp(self):
        temporal = tempfile.TemporaryDirectory()
        self.addCleanup(temporal.cleanup)
        self.carpeta = Path(temporal.name) / "proyecto"
        shutil.copytree(BASE["carpeta"], self.carpeta)

    def ruta(self, nombre):
        """La ruta, dentro de la copia, de un archivo del proyecto (por su nombre: `colores.csv`, `por-idioma/ja.md`)."""
        return self.carpeta / ubicar(nombre)

    def estado(self):
        return {p.relative_to(self.carpeta): p.read_bytes() for p in sorted(self.carpeta.rglob("*")) if p.is_file()}

    def reescribir(self, nombre, cambiar):
        ruta = self.ruta(nombre)
        ruta.write_text(cambiar(ruta.read_text(encoding="utf-8")), encoding="utf-8")

    def ejecutar_con_cambio(self, nombre, cambiar, *argumentos):
        """Corre main() con un archivo cambiado y lo deja como estaba. Devuelve (código, stdout, stderr)."""
        ruta = self.ruta(nombre)
        original = ruta.read_text(encoding="utf-8")
        try:
            ruta.write_text(cambiar(original), encoding="utf-8")
            return ejecutar(self.carpeta, *argumentos)
        finally:
            ruta.write_text(original, encoding="utf-8")

    def fallo(self, *argumentos):
        """Corre main() y exige que salga con 1. Devuelve lo que escribió en stderr."""
        codigo, _, error = ejecutar(self.carpeta, *argumentos)
        self.assertEqual(codigo, 1, error)
        return error

    def regenerar(self):
        """Regenera el proyecto y exige que salga con 0."""
        self.assertEqual(ejecutar(self.carpeta)[0], 0)

    def comprobar_al_dia(self):
        """Exige que `--comprobar` pase."""
        self.assertEqual(ejecutar(self.carpeta, "--comprobar")[0], 0)

    def assertSinCambios(self, antes):
        """Exige que el proyecto sea byte a byte el de `antes` (el `estado()` de entonces)."""
        self.assertEqual({str(k): v for k, v in self.estado().items()}, {str(k): v for k, v in antes.items()})
