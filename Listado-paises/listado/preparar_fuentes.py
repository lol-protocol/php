"""Lectores de fuentes, natalidad y PIB."""
import json
from pathlib import Path
from listado.comun import ANIO_PIB_NOMINAL, ANIO_PIB_NOMINAL_MINIMO, filas_csv, serie_por_clave
from historia_poblacion import ANIO_FIN
from listado.preparar_constantes import ANIO_MAXIMO_GAPMINDER, FACTOR_NATALIDAD


def codigo_bm(clave):
    """Código del Banco Mundial a partir del de OWID: igual salvo Kosovo."""
    return "XKX" if clave == "OWID_KOS" else clave


def leer_bm(ruta):
    """Archivo del Banco Mundial (Country Code, Year, Value) -> codigo -> {anio: valor}."""
    return serie_por_clave(filas_csv(ruta), lambda f: f["Country Code"], lambda f: f["Year"],
                           lambda f: f["Value"])


def leer_gapminder(ruta, convertir=float):
    """Archivo DDF de Gapminder (geo o country, time, valor) -> código ISO alfa-3 -> {anio: valor}."""
    filas = filas_csv(ruta)
    (columna,) = set(filas[0]) - {"geo", "country", "time"}
    return serie_por_clave(filas, lambda f: (f.get("geo") or f["country"]).upper(), lambda f: f["time"],
                           lambda f: f[columna], convertir)


def leer_owid(ruta):
    """Archivo de un grapher de OWID (entity, code, year, valor[, owid_region]) -> código OWID -> {anio: valor}."""
    filas = filas_csv(ruta)
    (columna,) = set(filas[0]) - {"entity", "code", "year", "owid_region"}
    return serie_por_clave(filas, lambda f: f["code"], lambda f: f["year"], lambda f: f[columna])


def leer_bm_api(ruta):
    """JSON de la API del Banco Mundial (una página con todo) -> código ISO alfa-3 -> {anio: valor}."""
    meta, filas = json.loads(Path(ruta).read_text(encoding="utf-8"))
    if meta.get("pages", 1) != 1:  # per_page de descargar_fuentes.py ya no alcanza: faltarían países
        raise SystemExit(f"{Path(ruta).name} viene en {meta['pages']} páginas: sube per_page en la URL")
    return serie_por_clave(filas, lambda f: f["countryiso3code"], lambda f: f["date"], lambda f: f["value"])


def natalidad_pais(tasas, fecundidad, bm=None):
    """{anio: nacimientos por mil} de un país, hasta ANIO_FIN.

    tasas son las de Gapminder; bm, las del Banco Mundial. Con tasas de Gapminder, las del Banco
    Mundial entran solo después de ANIO_MAXIMO_GAPMINDER; sin ellas, entran todas. Los años sin
    dato entre dos tasas se interpolan. Antes de la primera tasa, FACTOR_NATALIDAD x fecundidad.
    Después de la última, la última escalada por la fecundidad (tasa(t) = tasa(u) x TFR(t) /
    TFR(u)), o constante si falta la fecundidad. Sin ninguna tasa: FACTOR_NATALIDAD x fecundidad;
    sin fecundidad tampoco, vacío.
    """
    desde = ANIO_MAXIMO_GAPMINDER if tasas else float("-inf")
    tasas = {**tasas, **{a: v for a, v in (bm or {}).items() if a > desde}}
    if not tasas:
        return {a: FACTOR_NATALIDAD * v for a, v in fecundidad.items() if a <= ANIO_FIN}
    primero = min(tasas)
    serie = {a: FACTOR_NATALIDAD * v for a, v in fecundidad.items() if a < primero}
    serie.update({a: v for a, v in tasas.items() if a <= ANIO_FIN})
    conocidos = sorted(tasas.items())
    for (a0, v0), (a1, v1) in zip(conocidos, conocidos[1:]):  # huecos: interpolación lineal
        for anio in range(a0 + 1, min(a1, ANIO_FIN + 1)):
            serie[anio] = v0 + (v1 - v0) * (anio - a0) / (a1 - a0)
    ultimo = max(tasas)
    for anio in range(ultimo + 1, ANIO_FIN + 1):
        if fecundidad.get(ultimo) and fecundidad.get(anio):
            serie[anio] = tasas[ultimo] * fecundidad[anio] / fecundidad[ultimo]
        else:
            serie[anio] = tasas[ultimo]
    return serie


def en_anio(serie, anio):
    """(año, valor) de ese año de la serie, o None si no lo tiene."""
    return (anio, serie[anio]) if anio in serie else None


def poner_dato(fila, columna, dato, formato, fuente, faltan, detalle):
    """Escribe en fila[columna] el dato (año, valor) con `formato` y anota su año y su fuente en detalle.

    Sin dato (None), deja la celda vacía y anota el país en la lista `faltan`. Es lo que hacía a
    mano, columna por columna, preparar_datos.main.
    """
    if dato is None:
        fila[columna] = ""
        faltan.append(fila["codigo"])
        return
    fila[columna] = formato(dato[1])
    detalle.append((fila["codigo"], columna, dato[0], fuente))


def ultimo_dato(serie, minimo):
    """(año, valor) del último año de la serie si es desde minimo; si no, None."""
    if not serie or max(serie) < minimo:
        return None
    return max(serie), serie[max(serie)]


def pib_nominal(serie):
    """(año, PIB per cápita) del último año del rango con dato, o None."""
    for anio in range(ANIO_PIB_NOMINAL, ANIO_PIB_NOMINAL_MINIMO - 1, -1):
        if anio in serie:
            return anio, serie[anio]
    return None


def formato_millones(personas):
    """Millones con tres cifras significativas como mínimo: 1450.9, 67.50, 4.00, 0.185, 0.034.

    Por debajo de un millón van tres decimales (con dos, 185 482 personas salían como 0,19: un 2 % de
    error); con un decimal o dos por encima, el error no pasa de un 0,5 %.
    """
    m = personas / 1e6
    return f"{m:.1f}" if m >= 10 else f"{m:.2f}" if m >= 1 else f"{m:.3f}"


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
