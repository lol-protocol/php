"""Qué se baja y de dónde: cada fuente, fijada por commit (salvo las que no tienen versiones fijas)."""
import urllib.parse

RAW = "https://raw.githubusercontent.com"
CO2 = f"{RAW}/owid/co2-data/382ee6c662b0ece26e111f263b44c029afad7787"
OWID = f"{RAW}/owid/owid-datasets/6155d4ca1ea14ef30e753010a25521eeb416e8a2/datasets"
SYSTEMA_GLOBALIS = f"{RAW}/open-numbers/ddf--gapminder--systema_globalis/ee190605fdec9d1c35c38e18e869a400a5818fe6/countries-etc-datapoints"
FASTTRACK = f"{RAW}/open-numbers/ddf--gapminder--fasttrack/dee8978535ee563526704d2793497f8537280469/countries_etc_datapoints"
WDI = f"{RAW}/datasets/world-development-indicators/4ebec5a2273f531ba238a34dbe440394dc5a6c4b"
POBLACION_BM = f"{RAW}/datasets/population/d4b1a4a9a17e2123baf0ef119de05bceced1ab1b/data/population.csv"
UD_AUTOMATIZACION = f"{RAW}/UniversalDependencies/docs-automation/b17e54a45d173e62aaeb41fc7b2933e3d62144c1"
UD_VERSION = "2.19"
MASAKHAPOS = f"{RAW}/masakhane-io/masakhane-pos/376f4161f0425584d4bd7664122b56fa026926d3/data"
MASAKHAPOS_LENGUAS = ["bam", "bbj", "ewe", "fon", "hau", "ibo", "kin", "lug", "luo", "mos",
                      "nya", "pcm", "sna", "swa", "tsn", "twi", "wol", "xho", "yor", "zul"]
COMMON_CRAWL = f"{RAW}/commoncrawl/cc-crawl-statistics/ea9a79ea09b492cd2a0afcafbe93daf8fee45564/plots/languages.csv"
# El grapher de Our World in Data no tiene versiones fijas: fuentes.sha256 guarda la que se usó.
POBLACION_OWID = ("https://ourworldindata.org/grapher/population.csv"
                  "?v=1&csvType=full&useColumnShortNames=true")
CORRUPCION_OWID = ("https://ourworldindata.org/grapher/ti-corruption-perception-index.csv"
                   "?v=1&csvType=full&useColumnShortNames=true")
NATURAL_EARTH = (f"{RAW}/nvkelso/natural-earth-vector/ca96624a56bd078437bca8184e78163e5039ad19"
                 "/geojson/ne_50m_admin_0_countries.geojson")


def owid(nombre):
    return f"{OWID}/{urllib.parse.quote(nombre)}/{urllib.parse.quote(nombre)}.csv"


def gapminder(base, indicador, por):
    return f"{base}/ddf--datapoints--{indicador}--by--{por}--time.csv"


def banco_mundial(indicador, desde):
    """La API del Banco Mundial tampoco tiene versiones fijas, y su SHA-256 no se guarda (ver SIN_HASH)."""
    return (f"https://api.worldbank.org/v2/country/all/indicator/{indicador}"
            f"?format=json&per_page=20000&date={desde}:2025")


# Se bajan, pero su SHA-256 no se guarda ni se compara: la API del Banco Mundial se actualiza sin aviso
# y no tiene versión fija. Si su cambio altera los datos, lo avisa el git diff de `--rehacer`.
SIN_HASH = {"natalidad-bm.json", "alfabetizacion-bm.json"}

# argumento de preparar_datos.py -> (archivo local, URL)
FUENTES_DE_DATOS = {
    "co2": ("owid-co2-data.csv", f"{CO2}/owid-co2-data.csv"),
    "poblacion-owid": ("poblacion-owid.csv", POBLACION_OWID),
    "maddison": ("maddison-2020.csv", owid("Maddison Project Database 2020 (Bolt and van Zanden (2020))")),
    "hyde": ("hyde-regiones.csv", owid("Global Population by Region with projections - HYDE (2016) & UN (2017)")),
    "natalidad-gapminder": ("natalidad-gapminder.csv",
                            gapminder(SYSTEMA_GLOBALIS, "crude_birth_rate_births_per_1000_population", "geo")),
    "idh": ("idh-gapminder.csv", gapminder(SYSTEMA_GLOBALIS, "hdi_human_development_index", "geo")),
    "alfabetizacion": ("alfabetizacion-gapminder.csv",
                       gapminder(SYSTEMA_GLOBALIS, "literacy_rate_adult_total_percent_of_people_ages_15_and_above", "geo")),
    "internet": ("internet-gapminder.csv", gapminder(SYSTEMA_GLOBALIS, "internet_users", "geo")),
    "fecundidad-gapminder": ("fecundidad-gapminder.csv",
                             gapminder(FASTTRACK, "children_per_woman_total_fertility", "country")),
    "pib-ppa": ("pib-ppa-gapminder.csv", gapminder(FASTTRACK, "gdp_pcap", "country")),
    "emigrantes": ("emigrantes-gapminder.csv", gapminder(FASTTRACK, "emigrant_n", "country")),
    "libertad": ("libertad-gapminder.csv", gapminder(FASTTRACK, "freedstatus_fh", "country")),
    "democracia": ("democracia-gapminder.csv", gapminder(FASTTRACK, "demox_eiu", "country")),
    "corrupcion": ("corrupcion-owid.csv", CORRUPCION_OWID),
    "pib-pc-bm": ("pib-pc.csv", f"{WDI}/indicators/ny.gdp.pcap.cd/data.csv"),
    "poblacion-bm": ("population.csv", POBLACION_BM),
    "natalidad-bm": ("natalidad-bm.json", banco_mundial("SP.DYN.CBRT.IN", 1960)),
    "alfabetizacion-bm": ("alfabetizacion-bm.json", banco_mundial("SE.ADT.LITR.ZS", 2010)),
}
# @deprecated desde diciembre de 2026: no se bajan, porque con la serie histórica de Our World in Data ya no
# cambian ningún dato. preparar_datos.py las acepta todavía como argumentos opcionales. Para volver a usar una,
# pásala a FUENTES_DE_DATOS y rehaz el manifiesto (--escribir-manifiesto).
FUENTES_RETIRADAS = {
    "clio": ("clio-infra.csv", owid("Population (Clio-infra (2016)), with Island of Ireland (Rep. + Northern)")),
    "poblacion-gapminder": ("poblacion-gapminder.csv",
                            gapminder(SYSTEMA_GLOBALIS, "total_population_with_projections", "geo")),
}

# archivo local -> URL de todo lo que se baja, menos los treebanks (fuentes_ud)
FIJAS = {
    **dict(FUENTES_DE_DATOS.values()),
    "codes_and_flags.yaml": f"{UD_AUTOMATIZACION}/codes_and_flags.yaml",
    "releases.json": f"{UD_AUTOMATIZACION}/valdan/releases.json",
    "languages.csv": COMMON_CRAWL,
    "ne_50m_admin_0_countries.geojson": NATURAL_EARTH,
    **{f"masakhane-pos/{lengua}/{parte}.txt": f"{MASAKHAPOS}/{lengua}/{parte}.txt"
       for lengua in MASAKHAPOS_LENGUAS for parte in ("train", "dev", "test")},
}


def fuentes_ud(treebanks):
    """Los stats.xml de los treebanks de UD de la versión UD_VERSION, que salen de su lista de la versión."""
    return {f"ud-stats/{t}.xml": f"{RAW}/UniversalDependencies/{t}/r{UD_VERSION}/stats.xml" for t in treebanks}
