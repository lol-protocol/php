"""preparar_lectores.leer_coeficientes y los atributos de leer_rda, con objetos de R armados a mano (sin .rda)."""
from .apoyo import *  # noqa: F401,F403


def con_nombres(valor, nombres):
    """Un objeto de R con su atributo `names`, en la forma que devuelve leer_rda."""
    return ("attr", valor, ("par", "names", nombres, None, None))


def objeto_de_demotools(columnas):
    """La lista con nombre de DemoTools: `coefficients` es un data.frame de columnas ax, bx, cx y vx."""
    coeficientes = con_nombres([columnas[c] for c in ("ax", "bx", "cx", "vx")], ["ax", "bx", "cx", "vx"])
    return con_nombres(["otra cosa", coeficientes], ["lt", "coefficients"])


class AtributosTest(unittest.TestCase):
    def test_los_atributos_salen_en_orden_como_pares(self):
        par = ("par", "names", ["a"], ("par", "class", ["tabla"], None, None), None)
        self.assertEqual(leer_rda.atributos_de(("attr", [], par)), [("names", ["a"]), ("class", ["tabla"])])

    def test_un_atributo_por_nombre_y_su_ausencia(self):
        objeto = con_nombres([], ["a", "b"])
        self.assertEqual(leer_rda.atributo_de(objeto, "names"), ["a", "b"])
        with self.assertRaisesRegex(KeyError, "class"):
            leer_rda.atributo_de(objeto, "class")

    def test_sin_atributos_la_lista_es_vacia(self):
        self.assertEqual(leer_rda.atributos_de(("attr", [], None)), [])


class CoeficientesTest(unittest.TestCase):
    def leer(self, objeto):
        with mock.patch.object(leer_rda, "cargar", lambda ruta: None), \
                mock.patch.object(leer_rda, "aplanar", lambda raiz: {"M": objeto}):
            return preparar_lectores.leer_coeficientes("x.rda", "M", "M")

    def test_una_fila_por_grupo_de_edad_con_los_cuatro_coeficientes(self):
        n = len(modelo.EDADES)
        filas = self.leer(objeto_de_demotools({c: [k + i / 10 for i in range(n)] for k, c in enumerate(("ax", "bx", "cx", "vx"))}))
        self.assertEqual(len(filas), n)
        self.assertEqual(filas[0], ["M", modelo.EDADES[0], "0.0", "1.0", "2.0", "3.0"])
        self.assertEqual([f[1] for f in filas], list(modelo.EDADES))

    def test_con_otro_numero_de_grupos_se_detiene(self):
        n = len(modelo.EDADES)
        columnas = {c: [0.0] * n for c in ("ax", "bx", "cx")} | {"vx": [0.0] * (n - 1)}
        with self.assertRaises(SystemExit) as error:
            self.leer(objeto_de_demotools(columnas))
        self.assertIn("24 grupos de edad", str(error.exception))
