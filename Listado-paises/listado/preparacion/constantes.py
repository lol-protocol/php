"""Constantes de la preparación de datos."""

ANIO_MINIMO_ALFABETIZACION = 2010  # la UNESCO no publica todos los años, y casi nunca en países ricos

ANIO_MINIMO_INTERNET = 2020

ANIO_MINIMO_GOBERNANZA = 2019  # libertad, democracia y corrupción

ESTATUS_LIBERTAD = {"F": "libre", "PF": "parcial", "NF": "no libre"}  # estatus de Freedom House

ANIO_MAXIMO_GAPMINDER = 2015  # después, la población de Gapminder es proyección

FACTOR_NATALIDAD = 7.0  # tasa bruta por mil ~ 7 x fecundidad total, para países sin tasa

SUDAMERICA = {"AR", "BO", "BR", "CL", "CO", "EC", "GY", "PY", "PE", "SR", "UY", "VE"}

POBLACION_POBLAMIENTO = 100_000  # ver empieza_poblado

# Deshabitados hasta poco antes del primer año de OWID, aunque la serie empiece en 1800 (Seychelles, 1770).
SIN_GENTE_ANTES = {"SC"}

# Primer año en que la fuente cuenta el territorio actual; antes cuenta uno mayor (ver al_territorio_actual).
# Irlanda: Maddison da toda la isla hasta 1920 y sin Irlanda del Norte desde 1921.
TERRITORIO_ACTUAL_DESDE = {"IE": 1921}

# @deprecated desde diciembre de 2026, con empalmar (listado/preparacion/serie.py).
EMPALME_MAXIMO = 1.5  # Clio-Infra se descarta si difiere más que esto (o su inversa) en el empalme

REGION_HYDE = {"África": "Africa", "Asia": "Asia", "Europa": "Europe", "Oceanía": "Oceania"}

# Denevan (1992), The Native Population of the Americas in 1492, 2.ª ed.: millones en 1492 por
# región. HYDE da un total parecido (unos 60 M en 1500) pero lo reparte mal: México y Brasil
# muy por encima, los Andes muy por debajo. Ver ajustar_america.
DENEVAN = {
    "Norteamérica": (3.79, {"US", "CA", "GL"}),
    "México": (17.174, {"MX"}),
    "Centroamérica": (5.625, {"BZ", "GT", "SV", "HN", "NI", "CR", "PA"}),
    # El Caribe queda como en HYDE: Denevan da 3 M, que es el factor más alto (x3,6) y el más
    # discutido (otros autores dan entre 0,5 y 1 M).
    "Andes": (15.696, {"CO", "EC", "PE", "BO", "CL"}),
    "Sudamérica baja": (8.619, {"BR", "VE", "GY", "SR", "PY", "UY", "AR"}),
}

ANIO_CONTACTO = 1500  # el punto de HYDE más cercano a 1492

# Las regiones de HYDE en co2-data, que llega hasta ANIO_POBLACION (HYDE, hasta 2015).
REGION_OWID = {"North and Central America": "North America"}

# Nombres que la fuente usa distinto de co2-data.
ALIAS = {"Czech Republic": "CZE", "Macedonia": "MKD", "Swaziland": "SWZ", "Timor": "TLS",
         "Puerto Rico": "PRI", "Kosovo": "OWID_KOS"}
