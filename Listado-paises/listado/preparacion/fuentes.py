"""Leer todas las fuentes de preparar_datos.py y reunirlas en un solo objeto."""
from dataclasses import dataclass, field

from listado.comun import ANIO_POBLACION, filas_csv, serie_por_clave
from listado.preparacion.constantes import ANIO_MAXIMO_GAPMINDER, ESTATUS_LIBERTAD
from listado.preparacion.historicas import leer_co2, leer_series_por_nombre
from listado.preparacion.lectores import codigo_bm, leer_bm, leer_bm_api, leer_gapminder, leer_owid


@dataclass
class Fuentes:
    """Cada fuente, ya leída: población, series históricas y los indicadores de cada país (por código OWID)."""
    poblacion: dict
    regiones: dict
    maddison: dict
    clio: dict  # retirada, como con_poblacion_gapminder: vacías si no se pasan (ver FUENTES_RETIRADAS)
    hyde: dict
    historica: dict
    tasas: dict
    natalidad_bm: dict
    fecundidad: dict
    idh: dict
    alfabetizacion: dict
    alfabetizacion_bm: dict
    internet: dict
    pib_ppa: dict
    emigrantes: dict
    gobernanza: tuple
    pib_pc_bm: dict
    con_poblacion_bm: list = field(default_factory=list)
    con_poblacion_gapminder: list = field(default_factory=list)


def completar_poblacion(poblacion, claves, poblacion_bm, poblacion_gapminder):
    """Sin población de OWID, la del Banco Mundial hasta el mismo año. Sin esa, la de Gapminder hasta
    ANIO_MAXIMO_GAPMINDER, que solo sirve para la serie larga (no tiene ANIO_POBLACION) y está retirada.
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
                                                leer_gapminder(args.poblacion_gapminder) if args.poblacion_gapminder else {})
    # Serie histórica por país de Our World in Data (HYDE 2023, Gapminder y ONU), desde el
    # 10 000 a. C. en la mayoría. Es la base de la serie larga.
    historica = serie_por_clave(filas_csv(args.poblacion_owid), "code", "year", "population_historical")
    return Fuentes(
        poblacion=poblacion, regiones=regiones, maddison=maddison, clio=clio, hyde=hyde, historica=historica,
        tasas=leer_gapminder(args.natalidad_gapminder), natalidad_bm=leer_bm_api(args.natalidad_bm),
        fecundidad=leer_gapminder(args.fecundidad_gapminder), idh=leer_gapminder(args.idh),
        alfabetizacion=leer_gapminder(args.alfabetizacion),
        alfabetizacion_bm=leer_bm_api(args.alfabetizacion_bm), internet=leer_gapminder(args.internet),
        pib_ppa=leer_gapminder(args.pib_ppa), emigrantes=leer_gapminder(args.emigrantes),
        gobernanza=(("libertad_fh", leer_gapminder(args.libertad, lambda v: ESTATUS_LIBERTAD[v])),
                    ("democracia_eiu", leer_gapminder(args.democracia)),
                    ("corrupcion_cpi", leer_owid(args.corrupcion))),
        pib_pc_bm=leer_bm(args.pib_pc_bm), con_poblacion_bm=con_bm, con_poblacion_gapminder=con_gapminder)
