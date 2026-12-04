"""Alias y omitidos de los nombres de país en Our World in Data y Gapminder."""



# Nombres de Our World in Data que no coinciden con `nombre_iso` de codigos_iso.csv.
ALIAS_OWID = {
    "Bolivia": "BO", "Brunei": "BN", "Cape Verde": "CV", "Cote d'Ivoire": "CI", "Curacao": "CW",
    "Czech Republic": "CZ", "Democratic Republic of Congo": "CD", "Iran": "IR", "Laos": "LA",
    "Macedonia": "MK", "Micronesia (country)": "FM", "Moldova": "MD", "North Korea": "KP",
    "Palestine": "PS", "Reunion": "RE", "Russia": "RU", "South Korea": "KR", "Swaziland": "SZ",
    "Syria": "SY", "Taiwan": "TW", "Tanzania": "TZ", "Timor": "TL", "Turkey": "TR", "Venezuela": "VE",
    "Vietnam": "VN", "Faeroe Islands": "FO",
}


# Regiones, grupos de ingreso y territorios de esa fuente que no son una fila de codigos_iso.csv.
OMITIDOS_OWID = frozenset({
    "Africa", "Aruba", "Asia", "Australia/New Zealand", "Caribbean", "Central America", "Central Asia",
    "Channel Islands", "Eastern Africa", "Eastern Asia", "Eastern Europe", "Europe", "French Guiana",
    "French Polynesia", "Guadeloupe", "Guam", "High-income countries", "Latin America and the Caribbean",
    "Least developed countries", "Less developed regions", "Less developed regions, excluding China",
    "Less developed regions, excluding least developed countries", "Low-income countries",
    "Lower-middle-income countries", "Martinique", "Mayotte", "Melanesia", "Micronesia",
    "Micronesia (region)", "Middle Africa", "Middle-income countries", "More developed regions",
    "Netherlands Antilles", "New Caledonia", "Northern Africa", "Northern America", "Northern Europe",
    "Oceania", "Polynesia", "Serbia (including Kosovo)", "South America", "South-Central Asia",
    "South-Eastern Asia", "Southern Africa", "Southern Asia", "Southern Europe", "Sub-Saharan Africa",
    "United States Virgin Islands", "Upper-middle-income countries", "Western Africa", "Western Asia",
    "Western Europe", "Western Sahara", "World",
    # Territorios y regiones que solo aparecen en el archivo de Riley y Clio Infra.
    "American Samoa", "Americas", "Anguilla", "Bonaire Sint Eustatius and Saba", "British Virgin Islands",
    "Cayman Islands", "Cook Islands", "Falkland Islands", "Montserrat", "Niue", "Northern Mariana Islands",
    "Saint Barthlemy", "Saint Helena", "Saint Martin (French part)", "Saint Pierre and Miquelon",
    "Sint Maarten (Dutch part)", "Tokelau", "Turks and Caicos Islands", "Vatican", "Wallis and Futuna",
})


# Códigos de Gapminder (en minúsculas) que no salen de `codigo_owid`, y los territorios que no son filas.
ALIAS_GAPMINDER = {"kos": "XK", "nld_curacao": "CW"}


OMITIDOS_GAPMINDER = frozenset({
    "abw", "aia", "asm", "cok", "cym", "esh", "flk", "gbg", "gbm", "glp", "guf", "gum", "hos", "maf",
    "mnp", "msr", "mtq", "myt", "ncl", "niu", "pyf", "shn", "spm", "stbar", "sxm", "tca", "tkl", "vgb",
    "vir", "wlf",
})


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
