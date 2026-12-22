"""Leer las fuentes de la serie larga de población: co2-data, Maddison, Clio-Infra y HYDE."""
from listado.comun import filas_csv, serie_por_clave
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


def leer_series_por_nombre(args, nombre_a_codigo):
    """Maddison (código -> {año: población}), Clio-Infra (código -> [(año, población)]) y HYDE regional."""
    maddison = serie_por_clave(filas_csv(args.maddison), lambda f: nombre_a_codigo.get(f["Entity"]),
                               lambda f: f["Year"], lambda f: f["Population"])
    clio = {}
    for f in filas_csv(args.clio):
        clave = nombre_a_codigo.get(f["Entity"])
        valor = next(v for k, v in f.items() if k.startswith("Population"))
        if clave and valor:
            clio.setdefault(clave, []).append((int(f["Year"]), float(valor)))
    hyde = {}
    for f in filas_csv(args.hyde):
        if f[COLUMNA_HYDE]:
            hyde.setdefault(f["Entity"], []).append((int(f["Year"]), float(f[COLUMNA_HYDE])))
    for serie in hyde.values():
        serie.sort()
    return maddison, clio, hyde
