"""Escribir lo que prepara preparar_datos.py y contar qué pasó con cada país."""
from listado.comun import (ANIO_EMIGRANTES, ANIO_PIB_NOMINAL, ANIO_PIB_NOMINAL_MINIMO, ANIO_PIB_PPA, ANIO_POBLACION,
                           escribir_dicts, escribir_filas, lista)
from listado.preparacion.constantes import (ANIO_CONTACTO, ANIO_MINIMO_ALFABETIZACION, ANIO_MINIMO_GOBERNANZA,
                                            ANIO_MINIMO_INTERNET, DENEVAN)


def filas_de_ajuste(factores_america, series):
    """Para historia_poblacion: [código, año hasta el que rige, factor] de cada país de América ajustado."""
    return sorted([c, ANIO_CONTACTO, f"{factores_america[region]:.6f}"]
                  for region, (_, codigos) in DENEVAN.items() if region in factores_america
                  for c in codigos if c in series)


def escribir_resultados(rutas, columnas, paises, series, factores_america, filas_natalidad, detalle):
    """Escribe los CSV que prepara preparar_datos.py; devuelve las filas de poblacion_larga.csv."""
    filas_larga = [(codigo, a, round(p)) for codigo, serie in series.items() for a, p in serie]
    escribir_filas(rutas.poblacion_larga, ["codigo", "anio", "poblacion"], filas_larga)
    # Para que historia_poblacion pueda calcular el escenario sin el ajuste (banda de incertidumbre).
    escribir_filas(rutas.ajuste_america, ["codigo", "hasta", "factor"], filas_de_ajuste(factores_america, series))
    escribir_filas(rutas.natalidad, ["codigo", "anio", "tasa_por_mil"], filas_natalidad)
    escribir_dicts(rutas.paises, columnas, paises)
    escribir_filas(rutas.datos_detalle, ["codigo", "columna", "anio", "fuente"], detalle)
    return filas_larga


def imprimir_resumen(filas_larga, filas_natalidad, factores_america, avisos, faltan, fuentes):
    """Los avisos de siempre: qué países quedaron sin serie, sin dato o con una fuente de reemplazo."""
    print(f"poblacion_larga.csv: {len(filas_larga)} filas; sin serie: {lista(avisos['sin_serie'])}; "
          f"extendidas con su región hasta {ANIO_POBLACION}: "
          f"{lista(avisos['extendidas'], 'ninguna')}; desde su poblamiento, sin nada antes: "
          f"{lista(avisos['poblados'])}; América hasta {ANIO_CONTACTO} ajustada a Denevan: "
          + ", ".join(f"{r} x{f:.2f}" for r, f in factores_america.items()))
    print(f"natalidad.csv: {len(filas_natalidad)} filas; sin tasa de Gapminder ni del Banco Mundial (qué usan): "
          f"{lista(faltan['natalidad'])}")
    print(f"paises.csv: población {ANIO_POBLACION} sin dato (vacía): {lista(faltan['poblacion_millones'])}")
    print(f"población del Banco Mundial (sin dato en OWID): {lista(fuentes.con_poblacion_bm)}")
    if fuentes.clio or fuentes.con_poblacion_gapminder:
        print(f"fuentes retiradas: Clio-Infra en {lista(avisos['con_clio'])}, descartada en "
              f"{lista(avisos['clio_descartada'])}; población de Gapminder en {lista(fuentes.con_poblacion_gapminder)}")
    print(f"paises.csv: emigrantes {ANIO_EMIGRANTES} sin dato (vacío): {lista(faltan['emigrantes_pct'])}")
    print("paises.csv: sin dato desde " + str(ANIO_MINIMO_GOBERNANZA) + " (vacío): "
          + "; ".join(f"{columna} {len(faltan[columna])}" for columna, _ in fuentes.gobernanza))
    print(f"paises.csv: PIB PPA {ANIO_PIB_PPA} sin dato (vacío): {lista(faltan['pib_per_capita_ppa_usd'])}")
    print(f"paises.csv: PIB nominal sin dato desde {ANIO_PIB_NOMINAL_MINIMO} (vacío): "
          f"{lista(faltan['pib_per_capita_usd'])}; de un año anterior a {ANIO_PIB_NOMINAL}: "
          f"{lista(faltan['nominal_anterior'])}")
    print(f"paises.csv: IDH sin dato (vacío): {lista(faltan['idh'])}")
    print(f"paises.csv: alfabetización sin dato desde {ANIO_MINIMO_ALFABETIZACION} (vacío): "
          f"{len(faltan['alfabetizacion_adultos'])} países; internet sin dato desde {ANIO_MINIMO_INTERNET}: "
          f"{lista(faltan['usuarios_internet'])}")
