"""Escenarios de ranking: el puesto de cada país con la regla vigente y con alternativas."""
from typing import Callable, NamedTuple

from listado.tablas.columnas import UMBRAL_GENEALOGIA, UMBRAL_POS
from listado.tablas.formato import clave_nombre, lineas_de_tabla


class Escenario(NamedTuple):
    """Una forma de ordenar los países. Las dos funciones reciben un dict con los índices: ig, io, il, ip e ipl."""
    nombre: str
    puntaje: Callable
    excluido: Callable

    def evaluar(self, d):
        """[puntaje, si está excluido] de un país."""
        return [self.puntaje(d), self.excluido(d)]


def inviable(d, margen=0):
    """True si el IO no pasa del umbral de exclusión, subido en `margen` puntos."""
    return d["io"] <= UMBRAL_GENEALOGIA + margen


def sin_corpus(d):
    return d["ipl"] <= UMBRAL_POS


def _sin_corpus_e_inviable(d):
    return sin_corpus(d) and inviable(d)


def _ig_por_io(d):
    return d["ig"] * d["io"]


def _il_por_ipl(d):
    return d["il"] * d["ipl"]


# El primer escenario de cada grupo es la regla vigente.
ESCENARIOS_GEN = [
    Escenario(f"Vigente: IG × IO, excluye IO ≤ {UMBRAL_GENEALOGIA}", _ig_por_io, inviable),
    Escenario(f"Excluye IO ≤ {UMBRAL_GENEALOGIA + 1}", _ig_por_io, lambda d: inviable(d, 1)),
    Escenario("Más peso al interés: IG² × IO", lambda d: d["ig"] ** 2 * d["io"], inviable),
    Escenario("Más peso a operar: IG × IO²", lambda d: d["ig"] * d["io"] ** 2, inviable),
]
ESCENARIOS_POS = [
    Escenario(f"Vigente: IL × IP local, excluye IP local ≤ {UMBRAL_POS} con IO ≤ {UMBRAL_GENEALOGIA}",
              _il_por_ipl, _sin_corpus_e_inviable),
    Escenario(f"Excluye IP local ≤ {UMBRAL_POS} (la regla anterior)", _il_por_ipl, sin_corpus),
    Escenario("IL × IP de la mejor lengua", lambda d: d["il"] * d["ip"], _sin_corpus_e_inviable),
    Escenario("Más peso a la lectura: IL² × IP local", lambda d: d["il"] ** 2 * d["ipl"], _sin_corpus_e_inviable),
]
PUESTOS_MOSTRADOS = 25  # de cada escenario, en escenarios.md


def puestos(registros, puntaje, excluido):
    """codigo -> puesto (1 = mejor; los empates comparten puesto) o None si está excluido."""
    validos = [d for d in registros if not excluido(d)]
    valores = sorted((puntaje(d) for d in validos), reverse=True)
    primero = {}
    for i, v in enumerate(valores, start=1):
        primero.setdefault(v, i)
    return {d["c"]: (primero[puntaje(d)] if not excluido(d) else None) for d in registros}


def tabla_de_puestos(registros, escenarios):
    """Las líneas de la tabla de un grupo de escenarios: los países que entran entre los PUESTOS_MOSTRADOS
    primeros de alguno, ordenados por el vigente."""
    nombres = {d["c"]: d["n"] for d in registros}
    tablas = [puestos(registros, e.puntaje, e.excluido) for e in escenarios]
    codigos = [c for c in nombres if any(t[c] is not None and t[c] <= PUESTOS_MOSTRADOS for t in tablas)]
    codigos.sort(key=lambda c: (tablas[0][c] is None, tablas[0][c] or 0, clave_nombre(nombres[c])))
    encabezados = ["País", *(f"{e.nombre} ({list(t.values()).count(None)} excl.)" for e, t in zip(escenarios, tablas))]
    filas = [[nombres[c], *("excl." if t[c] is None else str(t[c]) for t in tablas)] for c in codigos]
    return lineas_de_tabla(encabezados, filas)


def escenarios_md(registros):
    """El informe escenarios.md."""
    partes = ["# Escenarios de ranking", "",
              "> Generado por `generar_tabla.py`. No editar a mano. Cada columna es un escenario; el "
              "número es el puesto del país (los empates comparten puesto) y «excl.» indica que ese "
              "escenario lo excluye. La primera columna es la regla vigente.", ""]
    for titulo, escenarios in (("Genealogía", ESCENARIOS_GEN), ("Etiquetador POS", ESCENARIOS_POS)):
        partes += [f"## {titulo}", "", *tabla_de_puestos(registros, escenarios), ""]
    return "\n".join(partes)
