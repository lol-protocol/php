"""Lectores de las fuentes descargadas: Riley, Our World in Data, Gapminder y los coeficientes del modelo."""
import csv
from pathlib import Path
import leer_rda
import modelo
from comun import exportados
from preparar_alias import ALIAS_GAPMINDER, ALIAS_OWID, OMITIDOS_GAPMINDER, OMITIDOS_OWID
from preparar_bandas import _atributos
from preparar_constantes import REGIONES_DE_RILEY


def _leer_serie(ruta, claves, omitidos, columna_entidad, columna_anio, columna_valor, que_falta):
    """{alfa-2: {año: valor}} de un CSV de series por entidad.

    `claves` traduce la entidad a su alfa-2; las de `omitidos` se saltan, y una que no esté en ninguno de los dos
    detiene la lectura (`que_falta` completa el mensaje): un país nuevo no se pierde en silencio."""
    series, desconocidos = {}, set()
    for f in _filas(ruta):
        entidad = f[columna_entidad]
        if entidad in omitidos:
            continue
        if entidad not in claves:
            desconocidos.add(entidad)
            continue
        if f[columna_valor] != "":
            series.setdefault(claves[entidad], {})[int(f[columna_anio])] = float(f[columna_valor])
    if desconocidos:
        raise SystemExit(f"{que_falta}: {sorted(desconocidos)}")
    return series


def leer_riley(ruta, codigos):
    """{alfa-2: {año: esperanza de vida}} del archivo «Riley (2005), Clio Infra (2015) y ONU (2019)» de OWID."""
    return _leer_serie(ruta, {**_alfa2_por_nombre(codigos), **ALIAS_OWID}, OMITIDOS_OWID, "Entity", "Year", "Life expectancy",
                       "Entidades de Our World in Data (Riley) sin país ni omisión (añádelas a ALIAS_OWID u OMITIDOS_OWID)")


def leer_owid(ruta, codigos):
    """{alfa-2: {año: esperanza de vida}} del archivo de Our World in Data (por nombre de país)."""
    return _leer_serie(ruta, {**_alfa2_por_nombre(codigos), **ALIAS_OWID}, OMITIDOS_OWID, "Entity", "Year",
                       "Life expectancy (Gapminder, UN)",
                       "Entidades de Our World in Data sin país ni omisión (añádelas a ALIAS_OWID u OMITIDOS_OWID)")


def leer_gapminder(ruta, columna_entidad, columna_valor, codigos):
    """{alfa-2: {año: valor}} de un archivo de Gapminder (códigos alfa-3 en minúsculas)."""
    return _leer_serie(ruta, {**_alfa2_por_alfa3(codigos), **ALIAS_GAPMINDER}, OMITIDOS_GAPMINDER, columna_entidad, "time",
                       columna_valor, "Códigos de Gapminder sin país ni omisión (añádelos a ALIAS_GAPMINDER u OMITIDOS_GAPMINDER)")


def leer_riley_regiones(ruta):
    """{«R:Región»: {año: esperanza}} de las cinco regiones del archivo de Riley y Clio Infra, solo antes de 1800.

    Riley fija para cada región un valor de la «era previa a la transición sanitaria» y lo asigna al año 1770, «por
    coherencia»: no es una medición de esa década, sino el promedio de las estimaciones de los países de la región
    antes de que empezara su transición."""
    series = {}
    for f in _filas(ruta):
        region = REGIONES_DE_RILEY.get(f["Entity"])
        if region and f["Life expectancy"] != "" and int(f["Year"]) < 1800:
            series.setdefault(f"R:{region}", {})[int(f["Year"])] = float(f["Life expectancy"])
    return series


def _filas(ruta):
    with Path(ruta).open(encoding="utf-8", newline="") as f:
        return list(csv.DictReader(f))


def _alfa2_por_nombre(codigos):
    return {c["nombre_iso"]: c["codigo"] for c in codigos}


def _alfa2_por_alfa3(codigos):
    return {c["codigo_owid"].lower(): c["codigo"] for c in codigos}


def leer_coeficientes(ruta, sexo, nombre_objeto):
    """Las filas de modelo_logcuadratico.csv de un sexo: [sexo, edad, ax, bx, cx, vx], de un .rda de DemoTools."""
    objeto = leer_rda.aplanar(leer_rda.cargar(ruta))[nombre_objeto]
    # El objeto es una lista con nombre; `coefficients` es un data.frame con ax, bx, cx y vx por grupo de edad.
    nombres = next(a for a in _atributos(objeto) if a[0] == "names")[1]
    coeficientes = objeto[1][nombres.index("coefficients")]
    columnas = dict(zip(next(a for a in _atributos(coeficientes) if a[0] == "names")[1], coeficientes[1]))
    filas = [[sexo, edad] + [repr(columnas[c][i]) for c in ("ax", "bx", "cx", "vx")] for i, edad in enumerate(modelo.EDADES)]
    if any(len(columnas[c]) != len(modelo.EDADES) for c in ("ax", "bx", "cx", "vx")):
        raise SystemExit("el .rda no tiene los 24 grupos de edad esperados")
    return filas


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = exportados(globals(), __name__)
