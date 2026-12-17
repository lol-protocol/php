"""El modelo log-cuadrático y el lector de archivos .rda."""
from .apoyo import *  # noqa: F401,F403


class ModeloTest(unittest.TestCase):
    """modelo.py contra el ejemplo publicado de DemoTools: ambos sexos, 5q0 = 0,05 y e0 = 65."""

    REFERENCIA = {  # edad: (esperanza restante, proporción de sobrevivientes), de la documentación de DemoTools
        5: (63.386425, 0.95), 15: (53.981431, 0.9404629), 30: (40.557943, 0.9092514),
        45: (27.551048, 0.8562334), 60: (16.093687, 0.7216024), 75: (7.572554, 0.3936466),
    }

    def test_reproduce_el_ejemplo_de_demotools(self):
        obtenido = modelo.esperanzas_por_edad(50, 65.0, tuple(self.REFERENCIA))
        for edad, (e, l) in self.REFERENCIA.items():
            self.assertAlmostEqual(obtenido[edad][0], e, delta=0.01, msg=f"esperanza a los {edad}")
            self.assertAlmostEqual(obtenido[edad][1], l, delta=0.0005, msg=f"supervivencia a los {edad}")

    def test_k_hace_que_la_tabla_tenga_la_e0_pedida(self):
        for q5, e0 in ((0.05, 65.0), (0.4, 28.0), (0.01, 75.0), (0.2, 40.0)):
            k = modelo.resolver_k(q5, e0)
            self.assertIsNotNone(k)
            self.assertAlmostEqual(modelo.tabla(q5, k)[1][0], e0, places=6)

    def test_mas_mortalidad_menos_esperanza(self):
        self.assertGreater(modelo.tabla(0.05, -1.0)[1][0], modelo.tabla(0.05, 1.0)[1][0])

    def test_la_supervivencia_a_los_5_es_la_que_se_pidio(self):
        for q5 in (0.01, 0.1, 0.4):
            k = modelo.resolver_k(q5, 40.0 if q5 > 0.05 else 70.0)
            l, _ = modelo.tabla(q5, k)
            self.assertAlmostEqual(l[modelo.EDADES.index(5)], 1 - q5, places=9)

    def test_la_tabla_es_coherente(self):
        l, e = modelo.tabla(0.1, modelo.resolver_k(0.1, 50.0))
        self.assertEqual(len(l), 24)
        self.assertTrue(all(a > b for a, b in zip(l[:18], l[1:18])))   # hasta los 85 años, estrictamente
        self.assertTrue(all(a >= b for a, b in zip(l, l[1:])))         # y nunca sube
        vivos = [i for i in range(24) if l[i] > 0]   # a edades extremas la proporción puede llegar a 0
        self.assertGreaterEqual(len(vivos), 20)
        self.assertTrue(all(e[i] > 0 for i in vivos))
        edades = modelo.EDADES
        self.assertTrue(all(edades[i] + e[i] <= edades[i + 1] + e[i + 1] + 1e-9 for i in vivos[:-1]))

    def test_cuadra_con_la_derivacion_a_los_5_anios(self):
        # Dos caminos a la esperanza restante a los 5 años: la identidad de preparar_datos y la tabla del modelo.
        for q5, e0 in ((0.05, 65.0), (0.4, 28.0), (0.2, 40.0), (0.01, 75.0)):
            del_modelo = modelo.esperanzas_por_edad(q5 * 1000, e0, (5,))[5][0]
            self.assertAlmostEqual(preparar_series.esperanza_a_los_5(e0, q5 * 1000)[0], del_modelo, delta=0.4, msg=(q5, e0))

    def test_sin_solucion_es_none_no_un_error(self):
        self.assertIsNone(modelo.resolver_k(0.4, 90.0))              # tanta e0 con tanta mortalidad infantil
        self.assertIsNone(modelo.esperanzas_por_edad(0, 70.0, (15,)))  # sin mortalidad: no hay h = log(0)
        with self.assertRaises(ValueError):
            modelo.tabla(1.5, 0.0)

    def test_los_coeficientes_son_los_24_grupos_de_cada_sexo(self):
        for sexo in modelo.SEXOS:
            ax, bx, cx, vx = modelo.coeficientes(sexo)
            self.assertEqual((len(ax), len(bx), len(cx), len(vx)), (24,) * 4, sexo)
            self.assertEqual(vx[0], 0.0, sexo)  # a la edad 0 el modelo no depende de k

    def test_cada_sexo_tiene_su_modelo(self):
        m, f, t = (modelo.esperanzas_por_edad(50, 65.0, (15, 60), s) for s in ("M", "F", "T"))
        self.assertNotEqual(m, f)
        # Con la misma mortalidad infantil y la misma esperanza al nacer, el promedio de los dos sexos queda entre ellos.
        for edad in (15, 60):
            self.assertLess(min(m[edad][0], f[edad][0]) - 1.0, t[edad][0])
            self.assertGreater(max(m[edad][0], f[edad][0]) + 1.0, t[edad][0])

    def test_sexo_invalido(self):
        with self.assertRaises(ValueError):
            modelo.coeficientes("X")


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
