"""Casos de prueba y ayudantes de datos: la base de las pruebas de validadores, informes y revisión."""
from .carga import *  # noqa: F401,F403


def primera(filas, **criterios):
    """Índice de la primera fila que cumple todos los criterios."""
    return next(i for i, f in enumerate(filas) if all(f[campo] == valor for campo, valor in criterios.items()))


def universo_revisable(**cambios):
    """Lo que se puede revisar según los CSV reales (o con alguno cambiado)."""
    datos = {"idiomas": gt.IDIOMAS, "anotada": real("anotada"), "lexico": real("lexico"), "categorias": real("categorias")}
    return revision.universo({**datos, **cambios})


def real_y_fila(nombre, **criterios):
    """Copia de la tabla real `nombre` y, dentro de ella, la primera fila que cumple los criterios (para romperla)."""
    filas = real(nombre)
    return filas, filas[primera(filas, **criterios)]


def errores_de(validador, *argumentos):
    """Corre un `validar_*(…, errores)` y devuelve la lista de errores que llenó (los validadores la reciben al final)."""
    errores = []
    validador(*argumentos, errores)
    return errores


class PruebaConErrores(unittest.TestCase):
    def assertCadaValorRompe(self, tabla, campo, valores, fragmento, *, fila=0, solo=True, resultado=lambda r: r, **criterios):
        """Para cada valor, cambia `campo` en una fila de la tabla real y exige el error (el único, con solo=True).

        La fila es la `fila` o, con `criterios` (`tipo="sinonimo"`), la primera que los cumple. Con `self.validar(filas)` que
        devuelve más que los errores, `resultado` saca la lista de errores.
        """
        comprobar = self.assertSoloError if solo else self.assertHayError
        for valor in valores:
            filas = real(tabla)
            filas[primera(filas, **criterios) if criterios else fila][campo] = valor
            with self.subTest(valor=valor):
                comprobar(resultado(self.validar(filas)), fragmento)

    def assertSoloError(self, errores, fragmento):
        self.assertEqual(len(errores), 1, errores)
        self.assertIn(fragmento, errores[0])

    def assertHayError(self, errores, fragmento):
        self.assertTrue(any(fragmento in e for e in errores), f"ningún error contiene {fragmento!r}: {errores}")


def datos_reales():
    """Lo que generar-tabla.py le pasa a revision.py y a exportes.py, con los CSV reales (construir_datos, el mismo de main())."""
    return gt.construir_datos(real("anotada"), REAL["completa"], real("significados"), real("lexico"), real("referencias"),
                              real("evidencia"), real("culturales"), real("categorias"), gt.alias_de(REAL["anotada"]), cercanias=[])


def visor_real():
    """El HTML del visor con los datos reales: ya no se guarda en el repositorio, se construye con --visor."""
    if "visor" not in REAL:
        REAL["visor"] = revision.visor_html(datos_reales(), (AQUI / "plantillas" / "visor-plantilla.html").read_text(encoding="utf-8"))
    return REAL["visor"]


def conllu_real():
    """Las frases de ejemplo en CoNLL-U con los datos reales: se construye con --conllu, ya no se guarda."""
    if "conllu" not in REAL:
        REAL["conllu"] = exportes.ejemplos_conllu(datos_reales())
    return REAL["conllu"]


def huellas_reales():
    if "huellas" not in REAL:
        REAL["huellas"] = revision.huellas(datos_reales())
    return REAL["huellas"]
