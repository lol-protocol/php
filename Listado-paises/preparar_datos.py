#!/usr/bin/env python3
"""Prepara los datos a partir de fuentes publicadas en GitHub (OWID, Gapminder y Banco Mundial).

Uso (desde esta carpeta; las rutas apuntan a copias locales de las fuentes, ver README.md):

    python3 preparar_datos.py --co2 owid-co2-data.csv --maddison maddison-2020.csv \
        --hyde hyde-regiones.csv --natalidad-gapminder natalidad-gapminder.csv \
        --fecundidad-gapminder fecundidad-gapminder.csv --idh idh-owid.csv \
        --alfabetizacion alfabetizacion-gapminder.csv --internet internet-gapminder.csv \
        --emigrantes emigrantes-gapminder.csv --poblacion-owid poblacion-owid.csv \
        --libertad libertad-gapminder.csv --democracia democracia-gapminder.csv \
        --corrupcion corrupcion-owid.csv \
        --pib-ppa pib-ppa-gapminder.csv --pib-pc-bm pib-pc.csv --poblacion-bm population.csv \
        --natalidad-bm natalidad-bm.json --alfabetizacion-bm alfabetizacion-bm.json

--clio y --poblacion-gapminder (población de Clio-Infra y de Gapminder) son opcionales y están retiradas: ya no
cambian ningún dato. Ver FUENTES_RETIRADAS en listado/descarga/catalogo.py.

Escribe:
    poblacion_larga.csv  serie larga de población por país (codigo, anio, poblacion)
    natalidad.csv        natalidad por país desde 1800 (codigo, anio, tasa_por_mil)
    ajuste_america.csv   factor de Denevan de cada país de América (codigo, hasta, factor)
    datos_detalle.csv    año y fuente de cada dato de paises.csv (codigo, columna, anio, fuente)
    paises.csv           población 2024, IDH 2025, PIB per cápita nominal (2024) y PPA (2023),
                         alfabetización de adultos, usuarios de internet, emigrantes,
                         libertad (Freedom House), democracia (EIU) y corrupción (CPI)

Serie larga de cada país. Cada fuente solo cubre los años anteriores al primero de las de arriba:
    OWID histórica    población por país de Our World in Data (HYDE 2023, Gapminder y ONU), desde
                      el 10 000 a. C. en la mayoría, hasta 2023; la completa co2-data (2024).
    Maddison 2020     puntos anteriores (años 1, 1000, 1500...), si los hay. Los de Irlanda hasta 1920 son
                      de toda la isla: se llevan al territorio actual (TERRITORIO_ACTUAL_DESDE).
    HYDE              la serie regional multiplicada por la cuota del país en su región en el
                      primer año conocido. Supone que esa cuota fue constante hacia atrás.
Con la serie de OWID, Maddison y HYDE solo entran en los países cuya serie empieza
después del 10 000 a. C. Si empieza antes de 1800 con menos de POBLACION_POBLAMIENTO personas,
ese primer año es el poblamiento (islas del Caribe, Mauricio, Reunión, Tonga...; ver
empieza_poblado) y no se le agrega nada antes: la cuota de la región inventaría gente donde no
la había. Si empieza en 1800 o después (micro-estados y territorios sin dato propio antes), o
antes con mucha gente (Sudán del Sur, 859 000 en 1600), se completa hacia atrás, salvo los de
SIN_GENTE_ANTES.
Un país que co2-data (la población actual) no tiene usa la población del Banco Mundial desde 1960
(Puerto Rico, Gibraltar, Isla de Man). Si tampoco está ahí (Guernsey, Jersey, Reunión), su población
actual es la del último año de la serie histórica de OWID, el anterior a ANIO_POBLACION
(103 680 en Jersey, 64 043 en Guernsey y 874 883 en Reunión en 2023).

Natalidad (ver natalidad_pais): la tasa bruta de Gapminder desde 1800, la del Banco Mundial en los
años que tiene (SP.DYN.CBRT.IN, de 1960 a 2024) y, hasta ANIO_FIN, la última tasa escalada por la
fecundidad de Gapminder. Un país sin tasa usa FACTOR_NATALIDAD x
fecundidad; uno sin ninguna de las dos no entra en natalidad.csv (historia_poblacion usa la de
su época).

PIB per cápita nominal: el indicador del Banco Mundial (NY.GDP.PCAP.CD), del último año entre
ANIO_PIB_NOMINAL_MINIMO y ANIO_PIB_NOMINAL con dato.
PIB per cápita PPA: el de Gapminder de ANIO_PIB_PPA, en dólares internacionales de 2021 (basado
en el Banco Mundial).
IDH: el del PNUD de ANIO_IDH, del Informe sobre Desarrollo Humano 2026, vía el grapher de Our World in Data.
Libertad (estatus de Freedom House), democracia (índice de la EIU, 0-100) y corrupción (índice de
percepción de Transparencia Internacional, 0-100, 100 = sin corrupción): el último dato de cada
país desde ANIO_MINIMO_GOBERNANZA. Libertad y democracia vienen vía Gapminder; la corrupción, del
grapher de Our World in Data, que va un año por delante de Gapminder y trae Hong Kong, Kosovo y
Taiwán.
Alfabetización de adultos (UNESCO) y usuarios de internet (Banco Mundial), también vía Gapminder:
el último dato de cada país desde ANIO_MINIMO_ALFABETIZACION y ANIO_MINIMO_INTERNET. Los países sin
alfabetización en Gapminder usan la que copia el Banco Mundial (SE.ADT.LITR.ZS), también de la UNESCO.
Emigrantes: los de ANIO_EMIGRANTES (ONU, vía Gapminder), en porcentaje de la población residente.

Solo biblioteca estándar.
"""
from collections import defaultdict

from listado.comun import filas_csv, leer_argumentos, leer_csv
from listado.descarga.catalogo import FUENTES_DE_DATOS, FUENTES_RETIRADAS
from listado.preparacion.fuentes import leer_fuentes
from listado.preparacion.fila import completar_fila, natalidad_del_pais
from listado.preparacion.pais import serie_del_pais
from listado.preparacion.salida import escribir_resultados, imprimir_resumen
from listado.preparacion.serie import ajustar_america
from listado.rutas import RUTAS

FUENTES = tuple(FUENTES_DE_DATOS)


def main(argv=None, rutas=RUTAS):
    args = leer_argumentos(__doc__, FUENTES, argv, opcionales=FUENTES_RETIRADAS)
    columnas, paises = leer_csv(rutas.paises)
    owid = {f["codigo"]: f["codigo_owid"] for f in filas_csv(rutas.codigos_iso)}
    fuentes = leer_fuentes(args, owid.values())

    avisos, faltan = defaultdict(list), defaultdict(list)  # nombre -> países de los que hay que avisar
    series, filas_natalidad, detalle = {}, [], []  # detalle: (código, columna, año, fuente) de cada dato con valor
    for fila in paises:
        codigo, clave = fila["codigo"], owid[fila["codigo"]]
        serie = serie_del_pais(fila, clave, fuentes, avisos)
        if serie:
            series[codigo] = serie
        completar_fila(fila, clave, fuentes, faltan, detalle)
        filas_natalidad += natalidad_del_pais(codigo, clave, fuentes, faltan)

    factores_america = ajustar_america(series)
    filas_larga = escribir_resultados(rutas, columnas, paises, series, factores_america, filas_natalidad, detalle)
    imprimir_resumen(filas_larga, filas_natalidad, factores_america, avisos, faltan, fuentes)


if __name__ == "__main__":
    main()
