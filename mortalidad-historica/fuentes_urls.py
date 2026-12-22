"""De dónde sale cada fuente de los datos externos: URL fijadas por commit de GitHub, y el nombre local de cada una.

Las usa descargar_fuentes.py; preparar_datos.py lee los archivos por esos nombres. Las licencias están en el README («Fuentes»).
"""
import urllib.parse

RAW = "https://raw.githubusercontent.com"
OWID = f"{RAW}/owid/owid-datasets/6155d4ca1ea14ef30e753010a25521eeb416e8a2/datasets"
SG = f"{RAW}/open-numbers/ddf--gapminder--systema_globalis/ee190605fdec9d1c35c38e18e869a400a5818fe6/countries-etc-datapoints"
FT = f"{RAW}/open-numbers/ddf--gapminder--fasttrack/dee8978535ee563526704d2793497f8537280469/countries_etc_datapoints"

_LARGA = "Long run life expectancy - Gapminder, UN"
DEMOTOOLS = f"{RAW}/timriffe/DemoTools/806cdc3afe5b3fe2bfd7e63232eb2222f719e230"
MONDO = f"{RAW}/monarch-initiative/mondo/bf25273f921b165ca2b49a85be4b1eb6b2bca278"
_LONDRES = "Deaths from Smalllpox and all causes in London 1629-1902"  # sí: «Smalllpox», con tres eles
_COLERA = "UK Cholera Death over the long-term - ONS"
_RILEY = "Life expectancy - Riley (2005), Clio Infra (2015), and UN (2019)"
_INGLATERRA = "Crude Birth and Death Rates (per 1,000), England and Wales 1541-2015 - Wrigley and Schofield, Mitche"  # el nombre está truncado en el repositorio


def _owid(nombre):
    return f"{OWID}/{urllib.parse.quote(nombre)}/{urllib.parse.quote(nombre)}.csv"


# archivo local -> URL
FUENTES = {
    "esperanza-larga-owid.csv": _owid(_LARGA),
    "muertes-londres-owid.csv": _owid(_LONDRES),
    "colera-gran-bretana-owid.csv": _owid(_COLERA),
    "mortalidad-0-5-gapminder.csv": f"{FT}/ddf--datapoints--child_mortality_0_5_year_olds_dying_per_1000_born--by--country--time.csv",
    "esperanza-mujeres-gapminder.csv": f"{SG}/ddf--datapoints--life_expectancy_female--by--geo--time.csv",
    "modelo-logcuadratico-b.rda": f"{DEMOTOOLS}/data/fitted_logquad_b.rda",
    "modelo-logcuadratico-f.rda": f"{DEMOTOOLS}/data/fitted_logquad_f.rda",
    "modelo-logcuadratico-m.rda": f"{DEMOTOOLS}/data/fitted_logquad_m.rda",
    "esperanza-riley-clio-owid.csv": _owid(_RILEY),
    "tasas-inglaterra-owid.csv": _owid(_INGLATERRA),
    "mondo-edit.obo": f"{MONDO}/src/ontology/mondo-edit.obo",
    "esperanza-hombres-gapminder.csv": f"{SG}/ddf--datapoints--life_expectancy_male--by--geo--time.csv",
}
