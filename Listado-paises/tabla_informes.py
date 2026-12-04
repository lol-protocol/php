"""Escenarios de ranking, resumen del README y puestos."""
from pathlib import Path
import statistics
import sys
from collections import Counter
from tabla_datos import UMBRAL_GENEALOGIA, UMBRAL_POS
from tabla_formato import clave_nombre


# Escenarios de ranking: (nombre, puntaje, excluido). El primero de cada grupo es la regla vigente.
ESCENARIOS_GEN = [
    ("Vigente: IG × IO, excluye IO ≤ 1", lambda d: d["ig"] * d["io"], lambda d: d["io"] <= 1),
    ("Excluye IO ≤ 2", lambda d: d["ig"] * d["io"], lambda d: d["io"] <= 2),
    ("Más peso al interés: IG² × IO", lambda d: d["ig"] ** 2 * d["io"], lambda d: d["io"] <= 1),
    ("Más peso a operar: IG × IO²", lambda d: d["ig"] * d["io"] ** 2, lambda d: d["io"] <= 1),
]


ESCENARIOS_POS = [
    ("Vigente: IL × IP local, excluye IP local ≤ 1 con IO ≤ 1", lambda d: d["il"] * d["ipl"],
     lambda d: d["ipl"] <= 1 and d["io"] <= 1),
    ("Excluye IP local ≤ 1 (la regla anterior)", lambda d: d["il"] * d["ipl"], lambda d: d["ipl"] <= 1),
    ("IL × IP de la mejor lengua", lambda d: d["il"] * d["ip"], lambda d: d["ipl"] <= 1 and d["io"] <= 1),
    ("Más peso a la lectura: IL² × IP local", lambda d: d["il"] ** 2 * d["ipl"],
     lambda d: d["ipl"] <= 1 and d["io"] <= 1),
]


PUESTOS_MOSTRADOS = 25


README = Path(__file__).resolve().parent / "README.md"


INICIO_RESUMEN = "<!-- resumen: lo escribe generar_tabla.py; no editar a mano -->"


FIN_RESUMEN = "<!-- fin del resumen -->"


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


def resumen_md(registros, niveles):
    """Las cifras que cambian con los datos, para el bloque «Resumen» del README."""
    def reparto(valores):
        return ", ".join(f"{n}: {sum(1 for v in valores if v == n)}" for n in range(5, 0, -1))

    def nombres(filtro):
        lista = sorted((d["n"] for d in registros if filtro(d)), key=clave_nombre)
        return ", ".join(lista[:-1]) + " y " + lista[-1] if len(lista) > 1 else "".join(lista)

    tipos = Counter(d["t"] for d in registros)
    medianas = []
    for nivel_io in range(1, 6):
        cpi = [d["cpi"] for d in registros if d["io"] == nivel_io and d["cpi"] is not None]
        if cpi:
            medianas.append(f"IO {nivel_io}: {statistics.median(cpi):g}")
    sin_corpus_dentro = sum(1 for d in registros if d["ipl"] <= UMBRAL_POS and not d["xp"])
    lineas = [
        f"- **Filas:** {len(registros)} ({tipos['estado']} estados, {tipos['territorio']} territorios y "
        f"{tipos['entidad disputada']} entidades disputadas).",
        f"- **Excluidos de genealogía** (IO ≤ {UMBRAL_GENEALOGIA}): {sum(d['xg'] for d in registros)}: "
        f"{nombres(lambda d: d['xg'])}. Con IO ≤ {UMBRAL_GENEALOGIA + 1} serían "
        f"{sum(1 for d in registros if d['io'] <= UMBRAL_GENEALOGIA + 1)}.",
        f"- **Excluidos del etiquetador POS:** {sum(d['xp'] for d in registros)}: "
        f"{nombres(lambda d: d['xp'])}. Otros {sin_corpus_dentro} no tienen corpus anotado en su lengua "
        "local y siguen dentro, con prioridad baja.",
        f"- **IP de la mejor lengua**, países por nivel: {reparto([d['ip'] for d in registros])}.",
        f"- **IP local**, países por nivel: {reparto([d['ipl'] for d in registros])}.",
        f"- **Lenguas por nivel:** {reparto(list(niveles.values()))}.",
        f"- **Corrupción mediana por IO** (100 = sin corrupción): {'; '.join(medianas)}.",
    ]
    return "\n".join(lineas)


def readme_con_resumen(resumen):
    texto = README.read_text(encoding="utf-8")
    if INICIO_RESUMEN not in texto or FIN_RESUMEN not in texto:
        sys.exit(f"README.md no tiene las marcas del resumen: {INICIO_RESUMEN} y {FIN_RESUMEN}")
    antes, resto = texto.split(INICIO_RESUMEN, 1)
    _, despues = resto.split(FIN_RESUMEN, 1)
    return f"{antes}{INICIO_RESUMEN}\n{resumen}\n{FIN_RESUMEN}{despues}"


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
