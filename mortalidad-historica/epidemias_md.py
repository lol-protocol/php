"""La página epidemias.md: las epidemias en orden cronológico."""
from md import cabecera, con_espacios, documento, tabla


def _anios_de(f):
    if not f["hasta"]:
        return f"{f['desde']}-…"
    return f["desde"] if f["desde"] == f["hasta"] else f"{f['desde']}-{f['hasta']}"


def _donde(f, nombres):
    if f["paises"]:
        return ", ".join(nombres[c] for c in f["paises"].split(";") if c)
    return f["regiones"].replace(";", ", ")


def _muertes(f):
    if f["muertes_min"] and f["muertes_min"] == f["muertes_max"]:
        muertes = con_espacios(f["muertes_min"])
    elif f["muertes_min"]:
        muertes = f"{con_espacios(f['muertes_min'])}–{con_espacios(f['muertes_max'])}"
    else:
        muertes = ""
    if f["mortalidad"]:
        return f"{muertes}: {f['mortalidad']}" if muertes else f["mortalidad"]
    return muertes


def tabla_epidemias(datos):
    """epidemias.md: las epidemias en orden cronológico, para leerlas de corrido."""
    nombres = {p["codigo"]: p["nombre"] for p in datos["paises"]}
    filas = sorted(datos["epidemias"], key=lambda f: (int(f["desde"]), f["id"]))
    return documento([
        *cabecera("Epidemias y pandemias"),
        "En orden cronológico. **Salvo las filas `verificado`, es un borrador de memoria sin comprobar contra una fuente:** "
        "las fechas y las cifras son órdenes de magnitud para saber qué pudo pasar en un año y un lugar, no datos para citar. "
        "`confianza` dice qué tan firme es la fila; con `paises` vacío, la epidemia cubre toda la región.",
        "",
        *tabla(["Años", "Epidemia", "Dónde", "Muertes", "Confianza", "Estado"],
               [[_anios_de(f), f["nombre"], _donde(f, nombres), _muertes(f), f["confianza"], f["estado"]] for f in filas]),
    ])
