"""Leer las fuentes de la serie larga de población: co2-data, Maddison, Clio-Infra y HYDE."""
from listado.comun import filas_csv, leer_csv, serie_por_clave
from listado.preparacion.constantes import ALIAS, REGION_HYDE

COLUMNA_HYDE = "Global Population by Region (HYDE (2016) and UN (2017))"
REGIONES_CO2 = set(REGION_HYDE.values()) | {"North America", "South America"}


def leer_co2(ruta):
    """co2-data: (población por país hasta 2024, población de los continentes, nombre -> código)."""
    poblacion, regiones, nombre_a_codigo = {}, {}, dict(ALIAS)
    for f in filas_csv(ruta):
        clave = f["iso_code"] or ("OWID_KOS" if f["country"] == "Kosovo" else "")
        if not clave:
            if f["population"] and f["country"] in REGIONES_CO2:
                regiones.setdefault(f["country"], []).append((int(f["year"]), float(f["population"])))
            continue
        nombre_a_codigo.setdefault(f["country"], clave)
        if f["population"]:
            poblacion.setdefault(clave, {})[int(f["year"])] = float(f["population"])
    return poblacion, regiones, nombre_a_codigo


def serie_por_nombre(ruta, columna, codigo=lambda nombre: nombre):
    """Archivo de owid-datasets (Entity, Year, columna) -> código (o nombre) -> {año: población}."""
    return serie_por_clave(filas_csv(ruta), lambda f: codigo(f["Entity"]), lambda f: f["Year"], lambda f: f[columna])


def en_orden(series):
    return {clave: sorted(serie.items()) for clave, serie in series.items()}


def leer_series_por_nombre(args, nombre_a_codigo):
    """Maddison (código -> {año: población}), Clio-Infra (código -> [(año, población)]) y HYDE regional.
    Clio-Infra está retirada (ver FUENTES_RETIRADAS en listado/descarga/catalogo.py): sin su archivo, vacía."""
    maddison = serie_por_nombre(args.maddison, "Population", nombre_a_codigo.get)
    clio = {}
    if args.clio:
        columna_clio = next(c for c in leer_csv(args.clio)[0] if c.startswith("Population"))
        clio = serie_por_nombre(args.clio, columna_clio, nombre_a_codigo.get)
    return maddison, en_orden(clio), en_orden(serie_por_nombre(args.hyde, COLUMNA_HYDE))
