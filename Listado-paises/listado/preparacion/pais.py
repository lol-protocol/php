"""La serie larga de población de un país: sus fuentes empalmadas, con lo que falta retroproyectado."""
from listado.comun import ANIO_POBLACION
from listado.preparacion.constantes import REGION_OWID, SIN_GENTE_ANTES, TERRITORIO_ACTUAL_DESDE
from listado.preparacion.serie import (al_territorio_actual, empalmar, empieza_poblado, extender, region_hyde,
                                       retroproyectar)


def puntos_modernos(clave, fuentes):
    """Los puntos de OWID (serie histórica) completados con la población actual, que llega un año más."""
    modernos = sorted(fuentes.historica.get(clave, {}).items())
    modernos += [(a, p) for a, p in sorted(fuentes.poblacion.get(clave, {}).items())
                 if not modernos or a > modernos[-1][0]]
    return modernos


def puntos_conocidos(clave, fuentes, modernos, poblado):
    """Los puntos de la serie sin retroproyectar: Maddison, Clio-Infra (empalmada; retirada) y los modernos.

    Devuelve (puntos, qué hizo Clio-Infra: "usada", "descartada" o None).
    """
    antiguos = [] if poblado else sorted((a, p) for a, p in fuentes.maddison.get(clave, {}).items()
                                         if not modernos or a < modernos[0][0])
    conocidos, clio = antiguos + modernos, None
    if conocidos and clave in fuentes.clio and not poblado:
        de_clio = empalmar(sorted(fuentes.clio[clave]), conocidos)
        if de_clio:
            clio = "usada"
        elif min(fuentes.clio[clave])[0] < conocidos[0][0]:
            clio = "descartada"
        conocidos = de_clio + conocidos
    return conocidos, clio


def serie_del_pais(fila, clave, fuentes, avisos):
    """Los puntos (año, población) de la serie larga del país, o None si no tiene ninguno.

    Anota en `avisos` (nombre -> lista de textos) lo que hizo con este país: poblados, con_clio,
    clio_descartada, extendidas y sin_serie.
    """
    codigo = fila["codigo"]
    modernos = puntos_modernos(clave, fuentes)
    poblado = empieza_poblado(modernos) or (codigo in SIN_GENTE_ANTES and bool(modernos))
    if poblado:
        avisos["poblados"].append(f"{codigo} ({modernos[0][0]})")
    conocidos, clio = puntos_conocidos(clave, fuentes, modernos, poblado)
    if clio:
        avisos["con_clio" if clio == "usada" else "clio_descartada"].append(codigo)
    if not conocidos:
        avisos["sin_serie"].append(codigo)
        return None
    if codigo in TERRITORIO_ACTUAL_DESDE:
        conocidos = al_territorio_actual(conocidos, TERRITORIO_ACTUAL_DESDE[codigo])
    region = region_hyde(fila)
    despues = []
    if conocidos[-1][0] < ANIO_POBLACION:
        despues = extender(conocidos, sorted(fuentes.regiones[REGION_OWID.get(region, region)]))
    if despues:
        avisos["extendidas"].append(f"{codigo} desde {conocidos[-1][0]}")
    antes = [] if poblado else retroproyectar(conocidos, fuentes.hyde[region])
    return antes + conocidos + despues
