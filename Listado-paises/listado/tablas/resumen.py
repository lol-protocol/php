"""El bloque «Resumen» del README: las cifras que cambian con los datos."""
import re
import statistics
import sys
from collections import Counter

from listado.niveles import reparto_por_nivel
from listado.rutas import RUTAS
from listado.tablas.columnas import UMBRAL_GENEALOGIA
from listado.tablas.escenarios import inviable, sin_corpus
from listado.tablas.formato import clave_nombre

INICIO_RESUMEN = "<!-- resumen: lo escribe generar_tabla.py; no editar a mano -->"

FIN_RESUMEN = "<!-- fin del resumen -->"


def enumeracion(nombres):
    """Los nombres en orden alfabético, como se escriben: «Cuba, Irán y Yemen», «Cuba e Irán»."""
    *otros, ultimo = sorted(nombres, key=clave_nombre) or [""]
    conjuncion = "e" if re.match("h?i(?!e)", clave_nombre(ultimo)[0]) else "y"
    return f"{', '.join(otros)} {conjuncion} {ultimo}" if otros else ultimo


def medianas_de_corrupcion(registros):
    """«IO 1: 16.5; IO 2: 26…»: la mediana del CPI de los países de cada IO, sin los que no tienen el dato."""
    por_io = {}
    for d in registros:
        if d["cpi"] is not None:
            por_io.setdefault(d["io"], []).append(d["cpi"])
    return "; ".join(f"IO {io}: {statistics.median(cpi):g}" for io, cpi in sorted(por_io.items()))


def resumen_md(registros, niveles):
    """Las cifras que cambian con los datos, para el bloque «Resumen» del README."""
    tipos = Counter(d["t"] for d in registros)
    fuera_gen, fuera_pos = ([d["n"] for d in registros if d[clave]] for clave in ("xg", "xp"))
    sin_corpus_dentro = sum(sin_corpus(d) and not d["xp"] for d in registros)
    lineas = [
        f"- **Filas:** {len(registros)} ({tipos['estado']} estados, {tipos['territorio']} territorios y "
        f"{tipos['entidad disputada']} entidades disputadas).",
        f"- **Excluidos de genealogía** (IO ≤ {UMBRAL_GENEALOGIA}): {len(fuera_gen)}: "
        f"{enumeracion(fuera_gen)}. Con IO ≤ {UMBRAL_GENEALOGIA + 1} serían "
        f"{sum(inviable(d, 1) for d in registros)}.",
        f"- **Excluidos del etiquetador POS:** {len(fuera_pos)}: "
        f"{enumeracion(fuera_pos)}. Otros {sin_corpus_dentro} no tienen corpus anotado en su lengua "
        "local y siguen dentro, con prioridad baja.",
        f"- **IP de la mejor lengua**, países por nivel: {reparto_por_nivel([d['ip'] for d in registros])}.",
        f"- **IP local**, países por nivel: {reparto_por_nivel([d['ipl'] for d in registros])}.",
        f"- **Lenguas por nivel:** {reparto_por_nivel(niveles.values())}.",
        f"- **Corrupción mediana por IO** (100 = sin corrupción): {medianas_de_corrupcion(registros)}.",
    ]
    return "\n".join(lineas)


def readme_con_resumen(resumen, ruta=RUTAS.readme):
    texto = ruta.read_text(encoding="utf-8")
    if INICIO_RESUMEN not in texto or FIN_RESUMEN not in texto:
        sys.exit(f"README.md no tiene las marcas del resumen: {INICIO_RESUMEN} y {FIN_RESUMEN}")
    antes, resto = texto.split(INICIO_RESUMEN, 1)
    _, despues = resto.split(FIN_RESUMEN, 1)
    return f"{antes}{INICIO_RESUMEN}\n{resumen}\n{FIN_RESUMEN}{despues}"

