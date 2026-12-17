"""Construcción de las filas de esperanza_vida.csv."""
from preparar_bandas import banda_a_los_5, modelo_con_bandas
from preparar_constantes import DECADA_MINIMA_ANTES_DE_1800, FUENTE_E0, FUENTE_E5, FUENTE_MODELO, FUENTE_MODELO_SEXO, FUENTE_RILEY, FUENTE_SEXO, PRIMERA_DECADA_POR_SEXO
from preparar_series import banda_de, esperanza_a_los_5, promedios_con_datos, promedios_por_decada


_ORDEN_SEXO = {"T": 0, "F": 1, "M": 2}
_FUENTES_MODELADAS = (FUENTE_MODELO, FUENTE_MODELO_SEXO, FUENTE_RILEY)


class _Filas:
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
        return sorted(self.filas, key=lambda f: (f[0], _ORDEN_SEXO[f[3]], f[4], f[1]))


def _ambos_sexos(acc, e0_total, q5, edades_modelo):
    """Edades 0 y 5 de ambos sexos, y las edades modeladas, de cada década con e0."""
    for codigo in sorted(e0_total):
        e0_dec = promedios_por_decada(e0_total[codigo])
        q5_dec = promedios_por_decada(q5.get(codigo, {}))
        for decada, e0 in e0_dec.items():
            ancho, rel, _ = banda_de(decada)
            acc.al_nacer(codigo, decada, "T", e0, FUENTE_E0, ancho)
            if decada not in q5_dec:
                continue
            por_edad = bandas = None
            if edades_modelo:
                por_edad, bandas = modelo_con_bandas(q5_dec[decada], e0, edades_modelo, "T", ancho, rel)
                if por_edad is None:
                    # El modelo no puede cuadrar las dos cifras de la fuente (en Gapminder, Barbados tiene una
                    # mortalidad de 0 a 5 años de más de 550 por mil): ninguna edad derivada de ellas es de fiar.
                    acc.sin_modelo.append(("T", codigo, decada))
                    continue
            # e5 y supervivencia salen de los promedios de la década: la identidad es lineal en e0 y
            # casi lineal en q5, y así la fila de edad 5 cuadra con la de edad 0.
            e5, l5 = esperanza_a_los_5(e0, q5_dec[decada])
            acc.agregar(codigo, decada, "T", 5, e5, l5, FUENTE_E5, banda_a_los_5(q5_dec[decada], e0, ancho, rel))
            for edad in edades_modelo:
                acc.agregar(codigo, decada, "T", edad, por_edad[edad][0], por_edad[edad][1], FUENTE_MODELO,
                            bandas.get(edad))


def _por_sexo(acc, e0_mujeres, e0_hombres, q5, edades_modelo):
    """Mujeres y hombres, desde 1950: edad 0 y, con `edades_modelo`, las edades 5 y las modeladas."""
    for sexo, series in (("F", e0_mujeres), ("M", e0_hombres)):
        for codigo in sorted(series):
            q5_dec = promedios_por_decada(q5.get(codigo, {}))
            for decada, e0 in promedios_por_decada(series[codigo], desde=PRIMERA_DECADA_POR_SEXO).items():
                ancho, rel, _ = banda_de(decada)
                acc.al_nacer(codigo, decada, sexo, e0, FUENTE_SEXO, ancho)
                if not (edades_modelo and decada in q5_dec):
                    continue
                edades = (5,) + tuple(edades_modelo)
                por_edad, bandas = modelo_con_bandas(q5_dec[decada], e0, edades, sexo, ancho, rel)
                if por_edad is None:
                    acc.sin_modelo.append((sexo, codigo, decada))
                    continue
                for edad in edades:
                    # A los 5 años no se guarda la supervivencia: sería la de ambos sexos, no la de este.
                    acc.agregar(codigo, decada, sexo, edad, por_edad[edad][0], None if edad == 5 else por_edad[edad][1],
                                FUENTE_MODELO_SEXO, bandas.get(edad))


def _antes_de_1800(acc, riley, riley_regiones):
    """La edad 0 de las décadas anteriores a 1800, de los países de `riley` y de las regiones de `riley_regiones`."""
    for codigo in sorted({**(riley or {}), **(riley_regiones or {})}):
        series = (riley or {}).get(codigo) or (riley_regiones or {})[codigo]
        for decada, e0 in promedios_con_datos(series, DECADA_MINIMA_ANTES_DE_1800, 1799).items():
            ancho, _, _ = banda_de(decada)
            acc.al_nacer(codigo, decada, "T", e0, FUENTE_RILEY, ancho)


def construir(e0_total, q5, e0_mujeres, e0_hombres, edades_modelo=(), riley=None, riley_regiones=None):
    """Las filas de esperanza_vida.csv (listas de texto, en el orden de COLUMNAS) a partir de las series.

    `edades_modelo` son las edades (grupos del modelo) para las que se agregan filas modeladas: de ambos sexos desde
    1800 y de mujeres y hombres desde 1950 (con la mortalidad de 0 a 5 años de ambos sexos, que no hay por sexo).
    `riley` ({país: {año: e0}}) agrega las décadas anteriores a 1800 de los pocos países que las tienen (edad 0);
    `riley_regiones` ({«R:Región»: {año: e0}}), el valor previo a la transición sanitaria de cada región."""
    acc = _Filas()
    _ambos_sexos(acc, e0_total, q5, edades_modelo)
    _por_sexo(acc, e0_mujeres, e0_hombres, q5, edades_modelo)
    _antes_de_1800(acc, riley, riley_regiones)
    construir.sin_modelo = acc.sin_modelo
    return acc.ordenadas()
