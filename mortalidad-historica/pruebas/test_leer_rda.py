"""El lector de archivos .rda."""
from .apoyo import *  # noqa: F401,F403


class LeerRdaTest(unittest.TestCase):
    """leer_rda sobre un archivo armado a mano: una lista con nombre `x` que contiene un vector de dos números."""

    @staticmethod
    def rda():
        import gzip
        import struct
        i = lambda n: struct.pack(">i", n)
        cuerpo = (i(0x402)                                  # LISTSXP con etiqueta
                  + i(1) + i(9) + i(1) + b"x"               # SYMSXP -> CHARSXP «x»
                  + i(14) + i(2) + struct.pack(">dd", 1.5, -2.0)   # REALSXP de dos números
                  + i(254))                                 # NULL: fin de la lista
        cabecera = b"RDX3\nX\n" + i(3) + i(0x040100) + i(0x030500) + i(5) + b"UTF-8"
        return gzip.compress(cabecera + cuerpo)

    def test_lee_un_vector_con_nombre(self):
        with tempfile.TemporaryDirectory() as tmp:
            ruta = Path(tmp) / "a.rda"
            ruta.write_bytes(self.rda())
            self.assertEqual(leer_rda.aplanar(leer_rda.cargar(ruta)), {"x": [1.5, -2.0]})

    def test_un_tipo_que_no_conoce_falla_en_vez_de_adivinar(self):
        import gzip
        import struct
        malo = gzip.compress(b"RDX3\nX\n" + struct.pack(">iii", 3, 0, 0) + struct.pack(">i", 5) + b"UTF-8" + struct.pack(">i", 3))
        with tempfile.TemporaryDirectory() as tmp:
            ruta = Path(tmp) / "b.rda"
            ruta.write_bytes(malo)
            with self.assertRaises(Exception):
                leer_rda.cargar(ruta)
