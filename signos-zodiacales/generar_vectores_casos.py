"""Casos de los vectores."""
import datetime
import zodiaco
from generar_exportar import publicos


def _consultas_por_nombre():
    """[consulta, tipo, número] de cada nombre y alias (tal cual, en mayúsculas y con los guiones como espacios), y de cuatro que no existen."""
    consultas = []
    for tipo, lista in zodiaco._LISTAS.items():
        for e in zodiaco.cargar_espiritus()[lista]:
            for nombre in zodiaco._nombres_de(e):
                for consulta in dict.fromkeys([nombre, nombre.upper(), nombre.replace("-", " ")]):
                    consultas.append([consulta, tipo, e["numero"]])
    return consultas + [[c, None, None] for c in ("Nadie", "", "  ", "Jeliell")]


# Las consultas cuyo primer argumento es una fecha: en «errores» va como texto, y cada lenguaje la convierte antes de llamar.
FUNCIONES_CON_FECHA = ("signo_occidental", "cuspide", "animal_chino_de_fecha", "angel_de_fecha", "demonio_de_fecha", "arbol_celta",
                       "arbol_de_fecha", "camino_de_vida", "anio_personal")


# Casos que tienen que fallar, para que cualquier port compruebe que también lanza excepción. «args» usa
# fechas como texto AAAA-MM-DD; el tipo de error es el de Python (TypeError o ValueError) y en un port
# basta con que lance cualquier excepción.
CASOS_DE_ERROR = (
    ("signo_occidental", ["1990-04-03", "marciano"]),
    ("cuspide", ["1990-04-03", "tropical", -1]),
    ("animal_chino", ["2026"]),
    ("animal_chino", [True]),
    ("animal_chino_de_fecha", ["2100-01-01"]),
    ("animal_chino_de_fecha", ["1899-12-31"]),
    ("nombre_del_anio", [2026, "xx"]),
    ("compatibilidad", ["rata", "aries"]),
    ("compatibilidad", ["rata", "no-existe"]),
    ("regentes_de_decanatos", ["rata"]),
    ("tramos_de_decanatos", [{"id": "rata", "tipo": "chino"}]),
    ("anios_del_animal", ["aries", 2000, 2030]),
    ("revision", ["xx"]),
    ("espiritu_por_nombre", [1]),
    ("tramos_de_espiritus", ["rata"]),
    ("tramos_de_espiritus", ["aries", "2025"]),
    ("cualidades_de", ["arcangel", 1, "es"]),
    ("cualidades_de", ["angel", 0, "es"]),
    ("cualidades_de", ["angel", 73, "es"]),
    ("cualidades_de", ["angel", True, "es"]),
    ("cualidades_de", ["angel", 1, "xx"]),
    ("rasgos_de", ["bosque", "beth", "es"]),
    ("rasgos_de", ["celta", "no-existe", "es"]),
    ("rasgos_de", ["celta", "beth", "xx"]),
    ("rasgos_de", ["horoscopo", "beth", "es"]),
    ("nakshatra_de_instante", ["1992-04-12"]),
    ("rasgos_de_numero", [10, "es"]),
    ("rasgos_de_numero", [1, "xx"]),
    ("rasgos_de_numero", ["1", "es"]),
    ("rasgos_de_numero", [True, "es"]),
    ("anio_personal", ["1990-04-03", 0]),
    ("anio_personal", ["1990-04-03", "2026"]),
    ("anio_personal", ["1990-04-03", True]),
    ("reducir_numero", [-5]),
    ("reducir_numero", [True]),
)


# Fechas para camino_de_vida y anio_personal: una cada 53 días de 1900 a 2099, más algunas que dan los números maestros (22, 11 y 33).
FECHAS_NUMEROLOGICAS = tuple(
    (datetime.date(1900, 1, 1) + datetime.timedelta(days=53 * k)).isoformat() for k in range(1377)
) + ("1980-01-03", "1980-01-19", "1980-04-29", "1999-12-31", "2000-01-01", "2024-02-29")


# Instantes para nakshatra_de_instante: uno cada 243 días y 7 horas a partir de 1900, de 1900 a 2099, y uno que cambia de
# nakshatra dentro de su segundo (en el 36,27): un port que descarte las fracciones da el anterior.
INSTANTES_LUNARES = tuple(
    (datetime.datetime(1900, 1, 1, tzinfo=datetime.timezone.utc) + datetime.timedelta(days=243 * k, hours=7 * k)).isoformat()
    for k in range(300)
) + ("2026-01-01T17:18:36.900000+00:00",)


# Entradas de cualidades_de que se prueban en los 30 idiomas (en español se prueban las 144).
MUESTRA_DE_CUALIDADES = (("angel", 1), ("angel", 25), ("demonio", 1), ("demonio", 25), ("demonio", 46))


# Instantes con huso horario: animal_chino_de_instante los pasa a la hora de China (UTC+8).
INSTANTES = (
    "2026-02-16T20:00:00+00:00",   # ya es 17/02 en China: Caballo
    "2026-02-16T15:59:59+00:00",   # 16/02 23:59:59 en China: Serpiente
    "2026-02-16T16:00:00+00:00",   # 17/02 00:00 en China: Caballo
    "2026-02-17T07:00:00-08:00",   # 17/02 23:00 en China: Caballo
    "2026-02-16T22:00:00-05:00",   # 17/02 11:00 en China: Caballo
    "2000-02-04T23:30:00-05:00",   # 05/02 12:30 en China: Dragón (Año Nuevo 05/02)
    "2000-02-05T00:30:00+09:00",   # 04/02 23:30 en China: Conejo
)


def _claves_de_arboles():
    """[(sistema, clave)] de los 13 meses celtas, los 21 árboles del horóscopo y los 27 nakshatras."""
    arb = zodiaco.cargar_arboles()
    return [(sistema, e[zodiaco._campo_clave_de(sistema)]) for sistema in zodiaco.SISTEMAS_DE_ARBOLES for e in zodiaco._entradas_de(sistema, arb)]


__all__ = publicos(globals())
