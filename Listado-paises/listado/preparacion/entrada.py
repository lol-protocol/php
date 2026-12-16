"""Leer todas las fuentes de preparar_datos.py y reunirlas en un solo objeto."""
from dataclasses import dataclass, field

from listado.comun import ANIO_POBLACION, filas_csv, serie_por_clave
from listado.preparacion.constantes import ALIAS, ANIO_MAXIMO_GAPMINDER, LIBERTAD, REGION_HYDE
from listado.preparacion.lectores import codigo_bm, leer_bm, leer_bm_api, leer_gapminder, leer_owid

COLUMNA_HYDE = "Global Population by Region (HYDE (2016) and UN (2017))"
REGIONES_CO2 = set(REGION_HYDE.values()) | {"North America", "South America"}


@dataclass
class Fuentes:
    """Cada fuente, ya leída: población, series históricas y los indicadores de cada país (por código OWID)."""
    poblacion: dict
    regiones: dict
    maddison: dict
    clio: dict
    hyde: dict
    historica: dict
    tasas: dict
    natalidad_bm: dict
    fecundidad: dict
    idh: dict
    alfabetizacion: dict
    internet: dict
    pib_ppa: dict
    emigrantes: dict
    gobernanza: tuple
    pib_pc_bm: dict
    con_poblacion_bm: list = field(default_factory=list)
    con_poblacion_gapminder: list = field(default_factory=list)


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


def completar_poblacion(poblacion, claves, poblacion_bm, poblacion_gapminder):
    """Sin población de OWID, la del Banco Mundial hasta el mismo año. Sin esa, la de Gapminder hasta
    ANIO_MAXIMO_GAPMINDER, que solo sirve para la serie larga (no tiene ANIO_POBLACION).
    Devuelve (los que usan el Banco Mundial, los que usan Gapminder)."""
    con_bm, con_gapminder = [], []
    for clave in claves:
        if clave not in poblacion and codigo_bm(clave) in poblacion_bm:
            poblacion[clave] = {a: p for a, p in poblacion_bm[codigo_bm(clave)].items() if a <= ANIO_POBLACION}
            con_bm.append(clave)
        elif clave not in poblacion and clave in poblacion_gapminder:
            poblacion[clave] = {a: p for a, p in poblacion_gapminder[clave].items() if a <= ANIO_MAXIMO_GAPMINDER}
            con_gapminder.append(clave)
    return con_bm, con_gapminder


def leer_fuentes(args, claves_owid):
    """Lee todas las fuentes que nombra `args` (los argumentos de preparar_datos.py)."""
    poblacion, regiones, nombre_a_codigo = leer_co2(args.co2)
    maddison, clio, hyde = leer_series_por_nombre(args, nombre_a_codigo)
    poblacion_bm = leer_bm(args.poblacion_bm)
    con_bm, con_gapminder = completar_poblacion(poblacion, claves_owid, poblacion_bm,
                                                leer_gapminder(args.poblacion_gapminder))
    # Serie histórica por país de Our World in Data (HYDE 2023, Gapminder y ONU), desde el
    # 10 000 a. C. en la mayoría. Es la base de la serie larga.
    historica = serie_por_clave(filas_csv(args.poblacion_owid), lambda f: f["code"], lambda f: f["year"],
                                lambda f: f["population_historical"])
    return Fuentes(
        poblacion=poblacion, regiones=regiones, maddison=maddison, clio=clio, hyde=hyde, historica=historica,
        tasas=leer_gapminder(args.natalidad_gapminder), natalidad_bm=leer_bm_api(args.natalidad_bm),
        fecundidad=leer_gapminder(args.fecundidad_gapminder), idh=leer_gapminder(args.idh),
        alfabetizacion=leer_gapminder(args.alfabetizacion), internet=leer_gapminder(args.internet),
        pib_ppa=leer_gapminder(args.pib_ppa), emigrantes=leer_gapminder(args.emigrantes),
        gobernanza=(("libertad_fh", leer_gapminder(args.libertad, lambda v: LIBERTAD[v])),
                    ("democracia_eiu", leer_gapminder(args.democracia)),
                    ("corrupcion_cpi", leer_owid(args.corrupcion))),
        pib_pc_bm=leer_bm(args.pib_pc_bm), con_poblacion_bm=con_bm, con_poblacion_gapminder=con_gapminder)
