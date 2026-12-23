"""Datos históricos: Londres, Inglaterra, países y las comprobaciones del cólera y de OMIM."""
from pathlib import Path
from comun import leer_csv
from preparar_constantes import FUENTE_COLERA, FUENTE_INGLATERRA, FUENTE_LONDRES


def _columna(fila, prefijo):
    """El nombre de la primera columna de `fila` que empieza por `prefijo` (los CSV de OWID añaden la fuente al nombre)."""
    return next(c for c in fila if c.startswith(prefijo))


def _serie_de_owid(ruta, columnas, convertir, fuente):
    """Las filas [año, *valores, "verificado", fuente] de un CSV de OWID, ordenadas.

    `columnas` son los prefijos de las columnas que se leen y `convertir` pasa el texto de cada una al valor que se
    guarda; se saltan los años en que falta alguna."""
    filas = []
    for fila in leer_csv(ruta)[1]:
        textos = [fila[_columna(fila, prefijo)] for prefijo in columnas]
        if "" in textos:
            continue
        filas.append([int(fila["Year"]), *(convertir(texto) for texto in textos), "verificado", fuente])
    return sorted(filas)


def construir_londres(ruta):
    """Las filas de londres_muertes.csv: [año, muertes totales, muertes por viruela, estado, fuente]."""
    return _serie_de_owid(ruta, ("Deaths from all causes", "Deaths from Smallpox"), lambda texto: int(float(texto)), FUENTE_LONDRES)


def construir_inglaterra(ruta):
    """Las filas de inglaterra_tasas.csv: [año, natalidad, mortalidad (por mil), estado, fuente], Inglaterra y Gales.

    Hasta 1861 la fuente (Wrigley y Schofield) da quinquenios, y el año de cada fila es el primero del quinquenio;
    desde 1862 son anuales (Mitchell) y, desde 2004, de la ONS del Reino Unido."""
    return _serie_de_owid(ruta, ("Crude Birth Rate", "Crude Death Rate"), lambda texto: f"{float(texto):g}", FUENTE_INGLATERRA)


def construir_paises(ruta):
    """Las filas de paises.csv: [código, nombre, región], de Listado-paises/paises.csv."""
    return sorted([fila["codigo"], fila["pais"], fila["region"]] for fila in leer_csv(ruta)[1])


def comprobar_colera(ruta, epidemias):
    """Falla si una epidemia `verificada` por la serie de cólera de Gran Bretaña no tiene su cifra.

    `epidemias` son las filas de epidemias.csv; las que traen la fuente `thomas-2015-owid` deben tener como
    muertes mínimas y máximas el valor de la serie en su último año (el de 1832 suma el brote de 1831-1832).
    """
    serie = {int(fila["Year"]): int(float(fila["Cholera deaths"])) for fila in leer_csv(ruta)[1]}
    for fila in epidemias:
        if fila["fuente"] != FUENTE_COLERA:
            continue
        esperado = serie.get(int(fila["hasta"]))
        if esperado is None or fila["muertes_min"] != str(esperado) or fila["muertes_max"] != str(esperado):
            raise SystemExit(f"epidemias.csv: {fila['id']} dice {fila['muertes_min']}-{fila['muertes_max']} muertes y la "
                             f"fuente dice {esperado} en {fila['hasta']}")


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
    for fila in hereditarias:
        if not fila["omim"]:
            continue
        omim, obsoleto = mondo.get(fila["mondo"], ([], False))
        if fila["omim"] not in omim or obsoleto:
            raise SystemExit(f"hereditarias.csv: {fila['id']}: OMIM {fila['omim']} no es un xref de {fila['mondo']} en MONDO"
                             + (" (término obsoleto)" if obsoleto else ""))
