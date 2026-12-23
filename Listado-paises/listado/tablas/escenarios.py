"""Escenarios de ranking: el puesto de cada país con la regla vigente y con alternativas."""
from listado.tablas.columnas import UMBRAL_GENEALOGIA, UMBRAL_POS
from listado.tablas.formato import clave_nombre


def _inviable(d):
    return d["io"] <= UMBRAL_GENEALOGIA


def _sin_corpus(d):
    return d["ipl"] <= UMBRAL_POS


def _sin_corpus_e_inviable(d):
    return _sin_corpus(d) and _inviable(d)


# Escenarios de ranking: (nombre, puntaje, excluido). El primero de cada grupo es la regla vigente.
ESCENARIOS_GEN = [
    (f"Vigente: IG × IO, excluye IO ≤ {UMBRAL_GENEALOGIA}", lambda d: d["ig"] * d["io"], _inviable),
    (f"Excluye IO ≤ {UMBRAL_GENEALOGIA + 1}", lambda d: d["ig"] * d["io"], lambda d: d["io"] <= UMBRAL_GENEALOGIA + 1),
    ("Más peso al interés: IG² × IO", lambda d: d["ig"] ** 2 * d["io"], _inviable),
    ("Más peso a operar: IG × IO²", lambda d: d["ig"] * d["io"] ** 2, _inviable),
]
ESCENARIOS_POS = [
    (f"Vigente: IL × IP local, excluye IP local ≤ {UMBRAL_POS} con IO ≤ {UMBRAL_GENEALOGIA}",
     lambda d: d["il"] * d["ipl"], _sin_corpus_e_inviable),
    (f"Excluye IP local ≤ {UMBRAL_POS} (la regla anterior)", lambda d: d["il"] * d["ipl"], _sin_corpus),
    ("IL × IP de la mejor lengua", lambda d: d["il"] * d["ip"], _sin_corpus_e_inviable),
    ("Más peso a la lectura: IL² × IP local", lambda d: d["il"] ** 2 * d["ipl"], _sin_corpus_e_inviable),
]
PUESTOS_MOSTRADOS = 25


def puestos(registros, puntaje, excluido):
    """codigo -> puesto (1 = mejor; los empates comparten puesto) o None si está excluido."""
    validos = [d for d in registros if not excluido(d)]
    valores = sorted((puntaje(d) for d in validos), reverse=True)
    primero = {}
    for i, v in enumerate(valores, start=1):
        primero.setdefault(v, i)
    return {d["c"]: (primero[puntaje(d)] if not excluido(d) else None) for d in registros}


def escenarios_md(registros):
    """Tabla de puestos por escenario: los países que entran entre los PUESTOS_MOSTRADOS primeros
    de algún escenario, ordenados por el vigente."""
    partes = ["# Escenarios de ranking", "",
              "> Generado por `generar_tabla.py`. No editar a mano. Cada columna es un escenario; el "
              "número es el puesto del país (los empates comparten puesto) y «excl.» indica que ese "
              "escenario lo excluye. La primera columna es la regla vigente.", ""]
    nombres = {d["c"]: d["n"] for d in registros}
    for titulo, escenarios in (("Genealogía", ESCENARIOS_GEN), ("Etiquetador POS", ESCENARIOS_POS)):
        tablas = [puestos(registros, puntaje, excluido) for _, puntaje, excluido in escenarios]
        excluidos = [sum(1 for v in t.values() if v is None) for t in tablas]
        codigos = [c for c in nombres if any(t[c] is not None and t[c] <= PUESTOS_MOSTRADOS for t in tablas)]
        codigos.sort(key=lambda c: (tablas[0][c] is None, tablas[0][c] or 0, clave_nombre(nombres[c])))
        enc = ["País"] + [f"{nombre} ({n} excl.)" for (nombre, _, _), n in zip(escenarios, excluidos)]
        partes += [f"## {titulo}", "", "| " + " | ".join(enc) + " |", "|" + "|".join(["---"] * len(enc)) + "|"]
        for c in codigos:
            partes.append("| " + " | ".join([nombres[c]] + [str(t[c]) if t[c] is not None else "excl."
                                                            for t in tablas]) + " |")
        partes.append("")
    return "\n".join(partes)

