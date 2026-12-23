"""La página epidemias.md: las epidemias en orden cronológico."""
from md import cabecera, con_espacios, documento, tabla


def _anios_de(fila):
    if not fila["hasta"]:
        return f"{fila['desde']}-…"
    return fila["desde"] if fila["desde"] == fila["hasta"] else f"{fila['desde']}-{fila['hasta']}"


def _donde(fila, nombres):
    if fila["paises"]:
        return ", ".join(nombres[c] for c in fila["paises"].split(";") if c)
    return fila["regiones"].replace(";", ", ")


def _muertes(fila):
    if fila["muertes_min"] and fila["muertes_min"] == fila["muertes_max"]:
        muertes = con_espacios(fila["muertes_min"])
    elif fila["muertes_min"]:
        muertes = f"{con_espacios(fila['muertes_min'])}–{con_espacios(fila['muertes_max'])}"
    else:
        muertes = ""
    if fila["mortalidad"]:
        return f"{muertes}: {fila['mortalidad']}" if muertes else fila["mortalidad"]
    return muertes


def tabla_epidemias(datos):
    """epidemias.md: las epidemias en orden cronológico, para leerlas de corrido."""
    nombres = {p["codigo"]: p["nombre"] for p in datos["paises"]}
    filas = sorted(datos["epidemias"], key=lambda fila: (int(fila["desde"]), fila["id"]))
    return documento([
        *cabecera("Epidemias y pandemias"),
        "En orden cronológico. **Salvo las filas `verificado`, es un borrador de memoria sin comprobar contra una fuente:** "
        "las fechas y las cifras son órdenes de magnitud para saber qué pudo pasar en un año y un lugar, no datos para citar. "
        "`confianza` dice qué tan firme es la fila; con `paises` vacío, la epidemia cubre toda la región.",
        "",
        *tabla(["Años", "Epidemia", "Dónde", "Muertes", "Confianza", "Estado"],
               [[_anios_de(fila), fila["nombre"], _donde(fila, nombres), _muertes(fila), fila["confianza"], fila["estado"]] for fila in filas]),
    ])
