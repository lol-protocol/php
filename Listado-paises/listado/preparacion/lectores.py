"""Lectores de los archivos de cada fuente: Banco Mundial, Gapminder y Our World in Data."""
import json
from pathlib import Path

from listado.comun import filas_csv, serie_por_clave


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

