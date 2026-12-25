"""Para las pruebas sobre los datos reales de esperanza_vida.csv."""
import comun


class FilasDeEsperanza:
    """Para las pruebas sobre los datos reales de esperanza_vida.csv: sus filas y un índice por (país, desde, sexo, edad)."""

    @classmethod
    def setUpClass(cls):
        cls.filas = comun.filas_csv("esperanza_vida")
        cls.indice = {(f["codigo"], f["desde"], f["sexo"], f["edad"]): f for f in cls.filas}
