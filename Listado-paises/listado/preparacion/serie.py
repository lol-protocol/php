"""Series largas de población: poblamiento, América, retroproyección y empalme."""
from listado.comun import ANIO_POBLACION, filas_csv
from listado.poblacion.nacimientos import poblacion_en
from listado.preparacion.constantes import ANIO_CONTACTO, DENEVAN, EMPALME_MAXIMO, POBLACION_POBLAMIENTO, REGION_HYDE, SUDAMERICA


def leer(ruta):
    """@deprecated desde noviembre de 2026: usa comun.filas_csv, que comparten todos los scripts."""
    return filas_csv(ruta)


def region_hyde(fila):
    if fila["region"] == "América":
        return "South America" if fila["codigo"] in SUDAMERICA else "North and Central America"
    return REGION_HYDE[fila["region"]]


def con_cuota(anio0, pob0, region, incluir):
    """Los puntos de la región cuyo año cumple incluir(año), por la cuota del país en anio0."""
    anios, pobs = [a for a, _ in region], [p for _, p in region]
    referencia = poblacion_en(anios, pobs, anio0)
    if referencia <= 0:
        raise SystemExit(f"La región no tiene población en {anio0}: no hay cuota con la que proyectar")
    return [(a, pob0 / referencia * p) for a, p in region if incluir(a)]


def empieza_poblado(historica):
    """True si la serie de OWID (pares año, población) empieza con el poblamiento del país.

    OWID (HYDE) arranca en el 10 000 a. C. salvo donde no había nadie: una serie que empieza
    antes de 1800 con poca gente marca la llegada de los primeros pobladores.
    """
    if not historica:
        return False
    anio0, pob0 = historica[0]
    return -10000 < anio0 < 1800 and pob0 < POBLACION_POBLAMIENTO


def al_territorio_actual(puntos, desde):
    """Los puntos anteriores a `desde`, que cuentan un territorio mayor, llevados al actual: por la razón entre
    la población de `desde` y la del punto anterior. Supone que ese reparto fue constante hacia atrás."""
    antes = [p for a, p in puntos if a < desde]
    if not antes:
        return puntos
    if desde not in dict(puntos):
        raise SystemExit(f"La serie no tiene {desde}: no se puede llevar lo anterior al territorio actual")
    factor = dict(puntos)[desde] / antes[-1]
    return [(a, p * factor if a < desde else p) for a, p in puntos]


def ajustar_america(series):
    """Escala los puntos de América hasta ANIO_CONTACTO para que cada región sume lo de DENEVAN.

    El factor de cada región es Denevan / suma de sus países en ANIO_CONTACTO, y se aplica igual a
    todos los años anteriores: conserva la forma de cada serie y cambia solo su nivel. Desde el
    punto siguiente (1600 en HYDE, ya después del derrumbe) la serie queda como estaba, y entre
    los dos la interpolación une ambos niveles. Devuelve {region: factor}.
    """
    factores = {}
    for region, (millones, codigos) in DENEVAN.items():
        presentes = [c for c in codigos if c in series]
        if not presentes:
            continue
        suma = sum(dict(series[c]).get(ANIO_CONTACTO, 0) for c in presentes)
        if not suma:
            raise SystemExit(f"{region}: sin población en {ANIO_CONTACTO} con la que ajustar a Denevan")
        factor = factores[region] = millones * 1e6 / suma
        for c in presentes:
            series[c] = [(a, p * factor if a <= ANIO_CONTACTO else p) for a, p in series[c]]
    return factores


def retroproyectar(conocidos, region):
    """Puntos anteriores al primer año conocido: región HYDE x cuota del país en ese año."""
    anio0, pob0 = conocidos[0]
    return con_cuota(anio0, pob0, region, lambda a: a < anio0)


def extender(conocidos, region, hasta=ANIO_POBLACION):
    """Puntos posteriores al último año conocido, hasta `hasta`: región x cuota del país en ese año.

    Así una serie que termina antes (Guernsey, Jersey y Reunión, en 2023) sigue la evolución de su
    región en vez de quedar congelada en su último valor.
    """
    anio1, pob1 = conocidos[-1]
    return con_cuota(anio1, pob1, region, lambda a: anio1 < a <= hasta)


def empalmar(viejos, conocidos):
    """@deprecated desde diciembre de 2026: solo la usa Clio-Infra, que ya no se baja (ver FUENTES_RETIRADAS).

    Puntos de viejos anteriores al primer año conocido, escalados para coincidir en ese año.

    El factor es población conocida / la de viejos interpolada en ese año. Si no está entre
    1 / EMPALME_MAXIMO y EMPALME_MAXIMO, las dos fuentes no cuentan lo mismo: devuelve [].
    """
    anio0, pob0 = conocidos[0]
    anteriores = [(a, p) for a, p in viejos if a < anio0]
    if not anteriores:
        return []
    referencia = poblacion_en([a for a, _ in viejos], [p for _, p in viejos], anio0)
    if referencia <= 0 or not 1 / EMPALME_MAXIMO <= pob0 / referencia <= EMPALME_MAXIMO:
        return []
    return [(a, p * pob0 / referencia) for a, p in anteriores]
