"""Las filas de esperanza_vida.csv que se van armando (las usa preparar_construir.py)."""
from preparar_constantes import FUENTE_MODELO, FUENTE_MODELO_SEXO, FUENTE_RILEY


_ORDEN_SEXO = {"T": 0, "F": 1, "M": 2}
_FUENTES_MODELADAS = (FUENTE_MODELO, FUENTE_MODELO_SEXO, FUENTE_RILEY)


class Filas:
    """Las filas de esperanza_vida.csv que se van armando, y las décadas en que el modelo no pudo cuadrar e0 con 5q0."""

    def __init__(self):
        self.filas = []
        self.sin_modelo = []  # (sexo, país, década)

    def agregar(self, codigo, decada, sexo, edad, esperanza, supervivencia, fuente, banda=None):
        calidad = "C" if fuente in _FUENTES_MODELADAS or decada < 1950 else "B"
        bajo, alto = ("", "") if not banda else (f"{banda[0]:.1f}", f"{banda[1]:.1f}")
        self.filas.append([
            codigo, decada, decada + 9, sexo, edad, f"{esperanza:.1f}",
            "" if supervivencia is None else f"{supervivencia:.3f}", bajo, alto, calidad, "verificado", fuente,
        ])

    def al_nacer(self, codigo, decada, sexo, e0, fuente, ancho):
        """La fila de edad 0, con la banda de ±`ancho` años."""
        self.agregar(codigo, decada, sexo, 0, e0, None, fuente, (e0 - ancho, e0 + ancho))

    def ordenadas(self):
        """El orden final es estable: país, sexo (T, F, M), edad, década."""
        return sorted(self.filas, key=lambda fila: (fila[0], _ORDEN_SEXO[fila[3]], fila[4], fila[1]))
