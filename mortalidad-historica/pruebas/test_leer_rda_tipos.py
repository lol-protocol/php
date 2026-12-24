"""leer_rda.Lector tipo por tipo (enteros, textos, listas, bytes, referencias, atributos) y los formatos de compresión."""
import bz2
import gzip
import lzma
import struct

from .apoyo import *  # noqa: F401,F403


def i(n):
    return struct.pack(">i", n)


def caracter(texto):
    return i(9) + i(len(texto)) + texto.encode("utf-8")


def leer(bytes_):
    return leer_rda.Lector(bytes_).item()


class LectorDeTiposTest(unittest.TestCase):
    def test_null_y_los_entornos_especiales(self):
        self.assertIsNone(leer(i(254)))
        self.assertEqual(leer(i(253)), ("env-especial", 253))

    def test_enteros_y_logicos(self):
        self.assertEqual(leer(i(13) + i(3) + i(1) + i(-2) + i(30)), [1, -2, 30])
        self.assertEqual(leer(i(10) + i(2) + i(1) + i(0)), [1, 0])

    def test_un_vector_largo_trae_la_longitud_en_dos_partes(self):
        self.assertEqual(leer(i(13) + i(-1) + i(0) + i(2) + i(7) + i(8)), [7, 8])

    def test_textos_con_un_valor_perdido(self):
        self.assertEqual(leer(i(16) + i(2) + caracter("hola") + i(9) + i(-1)), ["hola", None])

    def test_listas_genericas_y_expresiones(self):
        real = i(14) + i(1) + struct.pack(">d", 2.5)
        self.assertEqual(leer(i(19) + i(2) + real + real), [[2.5], [2.5]])
        self.assertEqual(leer(i(20) + i(1) + real), [[2.5]])

    def test_bytes_en_bruto(self):
        self.assertEqual(leer(i(24) + i(3) + b"abc"), b"abc")

    def test_un_atributo_cuelga_del_valor(self):
        etiqueta = i(0x402) + i(1) + caracter("names") + i(16) + i(1) + caracter("a") + i(254)
        self.assertEqual(leer(i(13 | 0x200) + i(1) + i(5) + etiqueta),
                         ("attr", [5], ("par", "names", ["a"], None, None)))

    def test_un_simbolo_repetido_se_lee_por_referencia(self):
        lector = leer_rda.Lector(i(1) + caracter("x") + i(255 | (1 << 8)))
        self.assertEqual((lector.item(), lector.item()), ("x", "x"))


class AbrirTest(unittest.TestCase):
    def test_abre_gzip_bz2_xz_y_sin_comprimir(self):
        contenido = b"RDX3\ncontenido"
        for nombre, comprimir in (("a.gz", gzip.compress), ("a.bz2", bz2.compress), ("a.xz", lzma.compress),
                                  ("a.rda", lambda b: b)):
            with self.subTest(nombre):
                tmp = carpeta_temporal(self)
                ruta = tmp / nombre
                ruta.write_bytes(comprimir(contenido))
                self.assertEqual(leer_rda.abrir(ruta), contenido)
