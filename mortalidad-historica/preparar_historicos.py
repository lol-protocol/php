"""Datos históricos: Londres, Inglaterra, países y las comprobaciones del cólera y de OMIM."""
from pathlib import Path
from preparar_constantes import FUENTE_COLERA, FUENTE_INGLATERRA, FUENTE_LONDRES
from preparar_lectores import _filas


def construir_londres(ruta):
    """Las filas de londres_muertes.csv: [año, muertes totales, muertes por viruela, estado, fuente]."""
    filas = []
    for f in _filas(ruta):
        columnas = [c for c in f if c not in ("Entity", "Year")]
        viruela = next(c for c in columnas if c.startswith("Deaths from Smallpox"))
        totales = next(c for c in columnas if c.startswith("Deaths from all causes"))
        if f[viruela] == "" or f[totales] == "":
            continue
        filas.append([int(f["Year"]), int(float(f[totales])), int(float(f[viruela])), "verificado", FUENTE_LONDRES])
    return sorted(filas)


def construir_inglaterra(ruta):
    """Las filas de inglaterra_tasas.csv: [año, natalidad, mortalidad (por mil), estado, fuente], Inglaterra y Gales.

    Hasta 1861 la fuente (Wrigley y Schofield) da quinquenios, y el año de cada fila es el primero del quinquenio;
    desde 1862 son anuales (Mitchell) y, desde 2004, de la ONS del Reino Unido."""
    filas = []
    for f in _filas(ruta):
        natalidad = next(f[c] for c in f if c.startswith("Crude Birth Rate"))
        mortalidad = next(f[c] for c in f if c.startswith("Crude Death Rate"))
        if natalidad == "" or mortalidad == "":
            continue
        filas.append([int(f["Year"]), f"{float(natalidad):g}", f"{float(mortalidad):g}", "verificado", FUENTE_INGLATERRA])
    return sorted(filas)


def construir_paises(ruta):
    """Las filas de paises.csv: [código, nombre, región], de Listado-paises/paises.csv."""
    return sorted([f["codigo"], f["pais"], f["region"]] for f in _filas(ruta))


def comprobar_colera(ruta, epidemias):
    """Falla si una epidemia `verificada` por la serie de cólera de Gran Bretaña no tiene su cifra.

    `epidemias` son las filas de epidemias.csv; las que traen la fuente `thomas-2015-owid` deben tener como
    muertes mínimas y máximas el valor de la serie en su último año (el de 1832 suma el brote de 1831-1832).
    """
    serie = {int(f["Year"]): int(float(f["Cholera deaths"])) for f in _filas(ruta)}
    for f in epidemias:
        if f["fuente"] != FUENTE_COLERA:
            continue
        esperado = serie.get(int(f["hasta"]))
        if esperado is None or f["muertes_min"] != str(esperado) or f["muertes_max"] != str(esperado):
            raise SystemExit(f"epidemias.csv: {f['id']} dice {f['muertes_min']}-{f['muertes_max']} muertes y la "
                             f"fuente dice {esperado} en {f['hasta']}")


def omim_de_mondo(ruta):
    """{id MONDO: ([códigos OMIM de sus xref], obsoleto)} del archivo OBO de MONDO (se lee como texto)."""
    resultado, actual = {}, None
    for linea in Path(ruta).read_text(encoding="utf-8").splitlines():
        if linea == "[Term]":
            actual = {"id": None, "omim": [], "obsoleta": False}
        elif linea == "" and actual is not None:
            if actual["id"]:
                resultado[actual["id"]] = (actual["omim"], actual["obsoleta"])
            actual = None
        elif actual is not None:
            if linea.startswith("id: "):
                actual["id"] = linea[4:]
            elif linea.startswith("is_obsolete: true"):
                actual["obsoleta"] = True
            elif linea.startswith("xref: OMIM:"):
                actual["omim"].append(linea[len("xref: OMIM:"):].split()[0])
    return resultado


def comprobar_omim(ruta, hereditarias):
    """Falla si el código OMIM de una enfermedad hereditaria no es un xref de su término MONDO (o este es obsoleto)."""
    mondo = omim_de_mondo(ruta)
    for f in hereditarias:
        if not f["omim"]:
            continue
        omim, obsoleto = mondo.get(f["mondo"], ([], False))
        if f["omim"] not in omim or obsoleto:
            raise SystemExit(f"hereditarias.csv: {f['id']}: OMIM {f['omim']} no es un xref de {f['mondo']} en MONDO"
                             + (" (término obsoleto)" if obsoleto else ""))


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
