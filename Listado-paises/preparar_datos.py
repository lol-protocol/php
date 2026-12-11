#!/usr/bin/env python3
"""Prepara los datos a partir de fuentes publicadas en GitHub (OWID, Gapminder y Banco Mundial).

Uso (desde esta carpeta; las rutas apuntan a copias locales de las fuentes, ver README.md):

    python3 preparar_datos.py --co2 owid-co2-data.csv --maddison maddison-2020.csv \
        --hyde hyde-regiones.csv --clio clio-infra.csv --natalidad-gapminder natalidad-gapminder.csv \
        --fecundidad-gapminder fecundidad-gapminder.csv --idh idh-gapminder.csv \
        --alfabetizacion alfabetizacion-gapminder.csv --internet internet-gapminder.csv \
        --emigrantes emigrantes-gapminder.csv --poblacion-gapminder poblacion-gapminder.csv \
        --libertad libertad-gapminder.csv --democracia democracia-gapminder.csv \
        --corrupcion corrupcion-owid.csv \
        --pib-ppa pib-ppa-gapminder.csv --pib-pc-bm pib-pc.csv --poblacion-bm population.csv

Escribe:
    poblacion_larga.csv  serie larga de población por país (codigo, anio, poblacion)
    natalidad.csv        natalidad por país desde 1800 (codigo, anio, tasa_por_mil)
    datos_detalle.csv    año y fuente de cada dato de paises.csv (codigo, columna, anio, fuente)
    paises.csv           población 2024, IDH 2023, PIB per cápita nominal y PPA de 2023,
                         alfabetización de adultos, usuarios de internet, emigrantes,
                         libertad (Freedom House), democracia (EIU) y corrupción (CPI)

Serie larga de cada país. Cada fuente solo cubre los años anteriores al primero de las de arriba:
    OWID histórica    población por país de Our World in Data (HYDE 2023, Gapminder y ONU), desde
                      el 10 000 a. C. en la mayoría, hasta 2023; la completa co2-data (2024).
    Maddison 2020     puntos anteriores (años 1, 1000, 1500...), si los hay.
    Clio-Infra        puntos cada 50 años desde 1500, empalmados (ver empalmar).
    HYDE              la serie regional multiplicada por la cuota del país en su región en el
                      primer año conocido. Supone que esa cuota fue constante hacia atrás.
Con la serie de OWID, Maddison, Clio-Infra y HYDE solo entran en los países cuya serie empieza
después del 10 000 a. C. Si empieza antes de 1800 con menos de POBLACION_POBLAMIENTO personas,
ese primer año es el poblamiento (islas del Caribe, Mauricio, Reunión, Tonga...; ver
empieza_poblado) y no se le agrega nada antes: la cuota de la región inventaría gente donde no
la había. Si empieza en 1800 o después (micro-estados y territorios sin dato propio antes), o
antes con mucha gente (Sudán del Sur, 859 000 en 1600), se completa hacia atrás, salvo los de
SIN_GENTE_ANTES.
Un país que co2-data (la población actual) no tiene usa la población del Banco Mundial desde 1960
(Puerto Rico, Gibraltar, Isla de Man) y, si tampoco está ahí, la de Gapminder hasta
ANIO_MAXIMO_GAPMINDER (Guernsey, Jersey, Reunión); esta última solo entra en la serie larga. Su
población actual es la del último año de la serie histórica de OWID, el anterior a ANIO_POBLACION
(103 680 en Jersey, 64 043 en Guernsey y 874 883 en Reunión en 2023).

Natalidad (ver natalidad_pais): la tasa bruta de Gapminder (1800-2015), la del Banco Mundial
después (SP.DYN.CBRT.IN, hasta 2024) y, hasta ANIO_FIN, la última tasa escalada por la fecundidad
de Gapminder. Un país sin tasa usa FACTOR_NATALIDAD x
fecundidad; uno sin ninguna de las dos no entra en natalidad.csv (historia_poblacion usa la de
su época).

PIB per cápita nominal: el indicador del Banco Mundial (NY.GDP.PCAP.CD), del último año entre
ANIO_PIB_NOMINAL_MINIMO y ANIO_PIB_NOMINAL con dato.
PIB per cápita PPA: el de Gapminder de ANIO_PIB_PPA, en dólares internacionales de 2021 (basado
en el Banco Mundial).
IDH: el del PNUD de ANIO_IDH, tal como lo publica Gapminder.
Libertad (estatus de Freedom House), democracia (índice de la EIU, 0-100) y corrupción (índice de
percepción de Transparencia Internacional, 0-100, 100 = sin corrupción): el último dato de cada
país desde ANIO_MINIMO_GOBERNANZA. Libertad y democracia vienen vía Gapminder; la corrupción, del
grapher de Our World in Data, que va un año por delante de Gapminder y trae Hong Kong, Kosovo y
Taiwán.
Alfabetización de adultos (UNESCO) y usuarios de internet (Banco Mundial), también vía Gapminder:
el último dato de cada país desde ANIO_MINIMO_ALFABETIZACION y ANIO_MINIMO_INTERNET.
Emigrantes: los de ANIO_EMIGRANTES (ONU, vía Gapminder), en porcentaje de la población residente.

Solo biblioteca estándar.
"""
import argparse
from listado.comun import (ANIO_EMIGRANTES, ANIO_IDH, ANIO_PIB_NOMINAL, ANIO_PIB_NOMINAL_MINIMO, ANIO_PIB_PPA,
                   lista, serie_por_clave,
                   ANIO_POBLACION, escribir_dicts, escribir_filas, filas_csv, leer_csv)
from listado.preparar_constantes import ALIAS, ANIO_CONTACTO, ANIO_MAXIMO_GAPMINDER, ANIO_MINIMO_ALFABETIZACION, ANIO_MINIMO_GOBERNANZA, ANIO_MINIMO_INTERNET, DENEVAN, LIBERTAD, REGION_HYDE, REGION_OWID, SIN_GENTE_ANTES
from listado.rutas import RUTAS
from listado.preparar_fuentes import (codigo_bm, en_anio, formato_millones, leer_bm, leer_bm_api, leer_gapminder, leer_owid,
                              natalidad_pais, pib_nominal, poner_dato, ultimo_dato)
from listado.preparar_serie import ajustar_america, empalmar, empieza_poblado, extender, region_hyde, retroproyectar
from listado.preparar_constantes import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from listado.preparar_serie import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from listado.preparar_fuentes import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)


def main(argv=None, rutas=RUTAS):
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    for nombre in ("co2", "maddison", "hyde", "clio", "natalidad-gapminder", "fecundidad-gapminder", "idh",
                   "alfabetizacion", "internet", "emigrantes", "poblacion-gapminder", "poblacion-owid", "libertad", "democracia", "corrupcion",
                   "pib-ppa", "pib-pc-bm", "poblacion-bm", "natalidad-bm"):
        ap.add_argument(f"--{nombre}", required=True)
    args = ap.parse_args(argv)

    columnas, paises = leer_csv(rutas.paises)
    owid = {f["codigo"]: f["codigo_owid"] for f in filas_csv(rutas.codigos_iso)}

    # co2-data: población hasta 2024.
    poblacion, regiones = {}, {}
    nombre_a_codigo = dict(ALIAS)
    for f in filas_csv(args.co2):
        clave = f["iso_code"] or ("OWID_KOS" if f["country"] == "Kosovo" else "")
        if not clave:
            if f["population"] and f["country"] in set(REGION_HYDE.values()) | {"North America", "South America"}:
                regiones.setdefault(f["country"], []).append((int(f["year"]), float(f["population"])))
            continue
        nombre_a_codigo.setdefault(f["country"], clave)
        if f["population"]:
            poblacion.setdefault(clave, {})[int(f["year"])] = float(f["population"])

    maddison = serie_por_clave(filas_csv(args.maddison), lambda f: nombre_a_codigo.get(f["Entity"]),
                               lambda f: f["Year"], lambda f: f["Population"])

    clio = {}
    for f in filas_csv(args.clio):
        clave = nombre_a_codigo.get(f["Entity"])
        valor = next(v for k, v in f.items() if k.startswith("Population"))
        if clave and valor:
            clio.setdefault(clave, []).append((int(f["Year"]), float(valor)))

    columna_hyde = "Global Population by Region (HYDE (2016) and UN (2017))"
    hyde = {}
    for f in filas_csv(args.hyde):
        if f[columna_hyde]:
            hyde.setdefault(f["Entity"], []).append((int(f["Year"]), float(f[columna_hyde])))
    for serie in hyde.values():
        serie.sort()

    tasas = leer_gapminder(args.natalidad_gapminder)
    natalidad_bm = leer_bm_api(args.natalidad_bm)
    fecundidad = leer_gapminder(args.fecundidad_gapminder)
    idh = leer_gapminder(args.idh)
    alfabetizacion = leer_gapminder(args.alfabetizacion)
    internet = leer_gapminder(args.internet)
    pib_ppa = leer_gapminder(args.pib_ppa)
    emigrantes = leer_gapminder(args.emigrantes)
    gobernanza = (("libertad_fh", leer_gapminder(args.libertad, lambda v: LIBERTAD[v])),
                  ("democracia_eiu", leer_gapminder(args.democracia)),
                  ("corrupcion_cpi", leer_owid(args.corrupcion)))

    pib_pc_bm, poblacion_bm = leer_bm(args.pib_pc_bm), leer_bm(args.poblacion_bm)
    # Sin población de OWID, la del Banco Mundial hasta el mismo año. Sin esa, la de Gapminder hasta
    # ANIO_MAXIMO_GAPMINDER, que solo sirve para la serie larga (no tiene ANIO_POBLACION).
    poblacion_gapminder = leer_gapminder(args.poblacion_gapminder)
    # Serie histórica por país de Our World in Data (HYDE 2023, Gapminder y ONU), desde el
    # 10 000 a. C. en la mayoría. Es la base de la serie larga.
    historica = serie_por_clave(filas_csv(args.poblacion_owid), lambda f: f["code"], lambda f: f["year"],
                                lambda f: f["population_historical"])
    con_poblacion_bm, con_poblacion_gapminder = [], []
    for clave in owid.values():
        if clave not in poblacion and codigo_bm(clave) in poblacion_bm:
            poblacion[clave] = {a: p for a, p in poblacion_bm[codigo_bm(clave)].items()
                                if a <= ANIO_POBLACION}
            con_poblacion_bm.append(clave)
        elif clave not in poblacion and clave in poblacion_gapminder:
            poblacion[clave] = {a: p for a, p in poblacion_gapminder[clave].items()
                                if a <= ANIO_MAXIMO_GAPMINDER}
            con_poblacion_gapminder.append(clave)

    con_clio, clio_descartada, extendidas, poblados = [], [], [], []
    series = {}  # codigo -> [(anio, poblacion)]
    filas_larga, filas_natalidad, sin_serie, sin_pob, sin_pib, sin_natalidad = [], [], [], [], [], []
    sin_idh, sin_nominal, nominal_anterior, sin_alfabetizacion, sin_internet = [], [], [], [], []
    sin_emigrantes, sin_gobernanza = [], {columna: [] for columna, _ in gobernanza}
    detalle = []  # (codigo, columna, anio, fuente) de cada dato con valor
    entero = lambda v: str(round(v))
    fuente_gobernanza = {"libertad_fh": "Freedom House vía Gapminder", "democracia_eiu": "EIU vía Gapminder",
                         "corrupcion_cpi": "Transparencia Internacional vía Our World in Data"}
    for fila in paises:
        codigo, clave = fila["codigo"], owid[fila["codigo"]]
        modernos = sorted(historica.get(clave, {}).items())
        # La serie histórica termina un año antes que la población actual: se completa con ella.
        modernos += [(a, p) for a, p in sorted(poblacion.get(clave, {}).items())
                     if not modernos or a > modernos[-1][0]]
        poblado = empieza_poblado(modernos) or (codigo in SIN_GENTE_ANTES and bool(modernos))
        if poblado:
            poblados.append(f"{codigo} ({modernos[0][0]})")
        antiguos = [] if poblado else sorted((a, p) for a, p in maddison.get(clave, {}).items()
                                             if not modernos or a < modernos[0][0])
        conocidos = antiguos + modernos
        if conocidos and clave in clio and not poblado:
            de_clio = empalmar(sorted(clio[clave]), conocidos)
            if de_clio:
                con_clio.append(codigo)
            elif min(clio[clave])[0] < conocidos[0][0]:
                clio_descartada.append(codigo)
            conocidos = de_clio + conocidos
        if conocidos:
            region = region_hyde(fila)
            despues = []
            if conocidos[-1][0] < ANIO_POBLACION:
                despues = extender(conocidos, sorted(regiones[REGION_OWID.get(region, region)]))
            if despues:
                extendidas.append(f"{codigo} desde {conocidos[-1][0]}")
            antes = [] if poblado else retroproyectar(conocidos, hyde[region])
            serie = antes + conocidos + despues
            series[codigo] = serie
        else:
            sin_serie.append(codigo)

        poblacion_actual = en_anio(poblacion.get(clave, {}), ANIO_POBLACION)
        fuente = "Banco Mundial" if clave in con_poblacion_bm else "Our World in Data"
        if poblacion_actual is None:
            # Sin población de ANIO_POBLACION (Guernsey, Jersey, Reunión): la del último año de la
            # serie histórica de OWID, si es del año anterior.
            poblacion_actual = ultimo_dato(historica.get(clave, {}), ANIO_POBLACION - 1)
            fuente = "Our World in Data (serie histórica)"
        poner_dato(fila, "poblacion_millones", poblacion_actual, formato_millones, fuente, sin_pob, detalle)
        emigrados = en_anio(emigrantes.get(clave, {}), ANIO_EMIGRANTES)
        porcentaje = None  # emigrantes sobre la población actual: sin ella (o en 0), sin dato
        if emigrados and poblacion_actual and poblacion_actual[1]:
            porcentaje = (ANIO_EMIGRANTES, 100 * emigrados[1] / poblacion_actual[1])
        poner_dato(fila, "emigrantes_pct", porcentaje, "{:.1f}".format, "ONU vía Gapminder", sin_emigrantes,
                   detalle)
        for columna, datos in gobernanza:
            # El estatus de libertad es texto; los índices, números.
            poner_dato(fila, columna, ultimo_dato(datos.get(clave, {}), ANIO_MINIMO_GOBERNANZA),
                       lambda v: v if isinstance(v, str) else f"{v:g}", fuente_gobernanza[columna],
                       sin_gobernanza[columna], detalle)
        poner_dato(fila, "pib_per_capita_ppa_usd", en_anio(pib_ppa.get(clave, {}), ANIO_PIB_PPA), entero,
                   "Gapminder (Banco Mundial)", sin_pib, detalle)
        nominal = pib_nominal(pib_pc_bm.get(codigo_bm(clave), {}))
        poner_dato(fila, "pib_per_capita_usd", nominal, entero, "Banco Mundial", sin_nominal, detalle)
        if nominal and nominal[0] != ANIO_PIB_NOMINAL:
            nominal_anterior.append(f"{codigo} {nominal[0]}")
        poner_dato(fila, "idh", en_anio(idh.get(clave, {}), ANIO_IDH), "{:.3f}".format, "PNUD vía Gapminder",
                   sin_idh, detalle)
        for columna, datos, minimo, faltan, fuente in (
                ("alfabetizacion_adultos", alfabetizacion, ANIO_MINIMO_ALFABETIZACION, sin_alfabetizacion,
                 "UNESCO vía Gapminder"),
                ("usuarios_internet", internet, ANIO_MINIMO_INTERNET, sin_internet, "Banco Mundial vía Gapminder")):
            poner_dato(fila, columna, ultimo_dato(datos.get(clave, {}), minimo), "{:.1f}".format, fuente, faltan,
                       detalle)

        natal = natalidad_pais(tasas.get(clave, {}), fecundidad.get(clave, {}),
                               natalidad_bm.get(codigo_bm(clave), {}))
        filas_natalidad += [(codigo, a, f"{v:.2f}") for a, v in sorted(natal.items())]
        if clave not in tasas and codigo_bm(clave) not in natalidad_bm:
            sin_natalidad.append(f"{codigo} ({'fecundidad' if natal else 'la de su época'})")

    factores_america = ajustar_america(series)
    filas_larga = [(codigo, a, round(p)) for codigo, serie in series.items() for a, p in serie]
    escribir_filas(rutas.poblacion_larga, ["codigo", "anio", "poblacion"], filas_larga)
    # Para que historia_poblacion pueda calcular el escenario sin el ajuste (banda de incertidumbre).
    escribir_filas(rutas.ajuste_america, ["codigo", "hasta", "factor"],
                   sorted([c, ANIO_CONTACTO, f"{factores_america[region]:.6f}"]
                          for region, (_, codigos) in DENEVAN.items() if region in factores_america
                          for c in codigos if c in series))
    escribir_filas(rutas.natalidad, ["codigo", "anio", "tasa_por_mil"], filas_natalidad)
    escribir_dicts(rutas.paises, columnas, paises)
    escribir_filas(rutas.datos_detalle, ["codigo", "columna", "anio", "fuente"], detalle)

    print(f"poblacion_larga.csv: {len(filas_larga)} filas; sin serie: {lista(sin_serie)}; "
          f"con puntos de Clio-Infra: {len(con_clio)}; Clio-Infra descartada en el empalme: "
          f"{lista(clio_descartada)}; extendidas con su región hasta {ANIO_POBLACION}: "
          f"{lista(extendidas, 'ninguna')}; desde su poblamiento, sin nada antes: "
          f"{lista(poblados)}; América hasta {ANIO_CONTACTO} ajustada a Denevan: "
          + ", ".join(f"{r} x{f:.2f}" for r, f in factores_america.items()))
    print(f"natalidad.csv: {len(filas_natalidad)} filas; sin tasa de Gapminder (qué usan): "
          f"{lista(sin_natalidad)}")
    print(f"paises.csv: población {ANIO_POBLACION} sin dato (vacía): {lista(sin_pob)}")
    print(f"población del Banco Mundial (sin dato en OWID): {lista(con_poblacion_bm)}; "
          f"de Gapminder, solo para la serie larga: {lista(con_poblacion_gapminder)}")
    print(f"paises.csv: emigrantes {ANIO_EMIGRANTES} sin dato (vacío): {lista(sin_emigrantes)}")
    print("paises.csv: sin dato desde " + str(ANIO_MINIMO_GOBERNANZA) + " (vacío): "
          + "; ".join(f"{columna} {len(faltan)}" for columna, faltan in sin_gobernanza.items()))
    print(f"paises.csv: PIB PPA {ANIO_PIB_PPA} sin dato (vacío): {lista(sin_pib)}")
    print(f"paises.csv: PIB nominal sin dato desde {ANIO_PIB_NOMINAL_MINIMO} (vacío): "
          f"{lista(sin_nominal)}; de un año anterior a {ANIO_PIB_NOMINAL}: "
          f"{lista(nominal_anterior)}")
    print(f"paises.csv: IDH sin dato (vacío): {lista(sin_idh)}")
    print(f"paises.csv: alfabetización sin dato desde {ANIO_MINIMO_ALFABETIZACION} (vacío): "
          f"{len(sin_alfabetizacion)} países; internet sin dato desde {ANIO_MINIMO_INTERNET}: "
          f"{lista(sin_internet)}")


if __name__ == "__main__":
    main()
