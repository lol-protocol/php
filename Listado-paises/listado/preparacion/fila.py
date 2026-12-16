"""Completar las columnas de datos de la fila de un país en paises.csv, y su natalidad."""
from listado.comun import (ANIO_EMIGRANTES, ANIO_IDH, ANIO_PIB_NOMINAL, ANIO_PIB_PPA, ANIO_POBLACION)
from listado.preparacion.valores_por_anio import en_anio, formato_millones, pib_nominal, poner_dato, ultimo_dato
from listado.preparacion.constantes import ANIO_MINIMO_ALFABETIZACION, ANIO_MINIMO_GOBERNANZA, ANIO_MINIMO_INTERNET
from listado.preparacion.lectores import codigo_bm
from listado.preparacion.natalidad import natalidad_pais

FUENTE_GOBERNANZA = {"libertad_fh": "Freedom House vía Gapminder", "democracia_eiu": "EIU vía Gapminder",
                     "corrupcion_cpi": "Transparencia Internacional vía Our World in Data"}


def entero(v):
    return str(round(v))


def poblacion_actual(clave, fuentes):
    """((año, población), fuente) de ANIO_POBLACION; sin ella, la del último año de la serie histórica de OWID,
    si es del año anterior (Guernsey, Jersey, Reunión)."""
    fuente = "Banco Mundial" if clave in fuentes.con_poblacion_bm else "Our World in Data"
    dato = en_anio(fuentes.poblacion.get(clave, {}), ANIO_POBLACION)
    if dato is None:
        return ultimo_dato(fuentes.historica.get(clave, {}), ANIO_POBLACION - 1), "Our World in Data (serie histórica)"
    return dato, fuente


def completar_fila(fila, clave, fuentes, faltan, detalle):
    """Escribe en `fila` las columnas de datos del país. Cada columna sin dato anota su país en
    `faltan` (columna -> códigos), y cada una con dato, su año y su fuente en `detalle`."""
    poblacion, fuente = poblacion_actual(clave, fuentes)
    poner_dato(fila, "poblacion_millones", poblacion, formato_millones, fuente, faltan["poblacion"], detalle)
    emigrados = en_anio(fuentes.emigrantes.get(clave, {}), ANIO_EMIGRANTES)
    porcentaje = None  # emigrantes sobre la población actual: sin ella (o en 0), sin dato
    if emigrados and poblacion and poblacion[1]:
        porcentaje = (ANIO_EMIGRANTES, 100 * emigrados[1] / poblacion[1])
    poner_dato(fila, "emigrantes_pct", porcentaje, "{:.1f}".format, "ONU vía Gapminder", faltan["emigrantes"], detalle)
    for columna, datos in fuentes.gobernanza:
        # El estatus de libertad es texto; los índices, números.
        poner_dato(fila, columna, ultimo_dato(datos.get(clave, {}), ANIO_MINIMO_GOBERNANZA),
                   lambda v: v if isinstance(v, str) else f"{v:g}", FUENTE_GOBERNANZA[columna], faltan[columna], detalle)
    poner_dato(fila, "pib_per_capita_ppa_usd", en_anio(fuentes.pib_ppa.get(clave, {}), ANIO_PIB_PPA), entero,
               "Gapminder (Banco Mundial)", faltan["pib_ppa"], detalle)
    nominal = pib_nominal(fuentes.pib_pc_bm.get(codigo_bm(clave), {}))
    poner_dato(fila, "pib_per_capita_usd", nominal, entero, "Banco Mundial", faltan["pib_nominal"], detalle)
    if nominal and nominal[0] != ANIO_PIB_NOMINAL:
        faltan["nominal_anterior"].append(f"{fila['codigo']} {nominal[0]}")
    poner_dato(fila, "idh", en_anio(fuentes.idh.get(clave, {}), ANIO_IDH), "{:.3f}".format, "PNUD vía Gapminder",
               faltan["idh"], detalle)
    for columna, datos, minimo, falta, fuente in (
            ("alfabetizacion_adultos", fuentes.alfabetizacion, ANIO_MINIMO_ALFABETIZACION, "alfabetizacion",
             "UNESCO vía Gapminder"),
            ("usuarios_internet", fuentes.internet, ANIO_MINIMO_INTERNET, "internet", "Banco Mundial vía Gapminder")):
        poner_dato(fila, columna, ultimo_dato(datos.get(clave, {}), minimo), "{:.1f}".format, fuente, faltan[falta],
                   detalle)


def natalidad_del_pais(codigo, clave, fuentes, faltan):
    """Las filas (código, año, tasa por mil) de natalidad.csv del país; anota en `faltan` el que no tiene
    tasa de Gapminder ni del Banco Mundial y qué usa en su lugar."""
    natal = natalidad_pais(fuentes.tasas.get(clave, {}), fuentes.fecundidad.get(clave, {}),
                           fuentes.natalidad_bm.get(codigo_bm(clave), {}))
    if clave not in fuentes.tasas and codigo_bm(clave) not in fuentes.natalidad_bm:
        faltan["natalidad"].append(f"{codigo} ({'fecundidad' if natal else 'la de su época'})")
    return [(codigo, a, f"{v:.2f}") for a, v in sorted(natal.items())]
