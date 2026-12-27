"""Consulta de signos desde datos/signos.json: el signo occidental de una fecha y el animal chino de un año.

    >>> import datetime, zodiaco
    >>> zodiaco.signo_occidental(datetime.date(1990, 4, 3))["id"]
    'aries'
    >>> zodiaco.signo_occidental(datetime.date(1990, 4, 3), sistema="sideral")["id"]
    'piscis'
    >>> a = zodiaco.animal_chino(2026)
    >>> a["signo"]["id"], a["elemento_del_anio"], a["tronco"]["hanzi"] + a["signo"]["rama"]["hanzi"]
    ('caballo', 'fuego', '丙午')
    >>> zodiaco.animal_chino_de_fecha(datetime.date(2026, 2, 16))["signo"]["id"]  # antes del Año Nuevo
    'serpiente'
    >>> [s["id"] for s in zodiaco.cuspide(datetime.date(1990, 4, 20))]
    ['aries', 'tauro']
    >>> zodiaco.nombre_del_anio(2026, "es"), zodiaco.nombre_del_anio(2026, "en"), zodiaco.nombre_del_anio(2026, "zh")
    ('Caballo de Fuego', 'Fire Horse', '火马')
    >>> zodiaco.compatibilidad("rata", "dragon")["afinidad"], zodiaco.compatibilidad("rata", "caballo")["afinidad"]
    ('alta', 'baja')
    >>> d = zodiaco.decanato(datetime.date(1990, 4, 3))
    >>> d["signo"]["id"], d["numero"], d["regente"], d["signo_regente"]["id"]
    ('aries', 2, 'sol', 'leo')
    >>> a = zodiaco.angel_de_fecha(datetime.date(1990, 4, 3))
    >>> a["angel"]["nombre"], a["coro"], a["tramo"]
    ('Sitael', 'serafines', [[3, 31], [4, 4]])
    >>> zodiaco.demonio_de_fecha(datetime.date(1990, 4, 3))["demonio"]["nombre"]
    'Vassago'
    >>> zodiaco.cualidades_de("angel", 3, "es"), zodiaco.cualidades_de("demonio", 1, "en")
    ('Construcción, protección, nobleza', 'Invisibility, wisdom')
    >>> c = zodiaco.arbol_celta(datetime.date(1990, 4, 3))
    >>> c["mes"]["ogham"], c["arbol"]["nombres"]["es"], c["arbol"]["cientifico"]
    ('Fearn', 'aliso', 'Alnus glutinosa')
    >>> h = zodiaco.arbol_de_fecha(datetime.date(1990, 4, 3))
    >>> h["arbol"]["nombres"]["es"], h["tramo"]
    ('serbal', [[4, 1], [4, 10]])
    >>> n = zodiaco.nakshatra_de_instante(datetime.datetime(1992, 4, 12, tzinfo=datetime.timezone.utc))
    >>> n["nakshatra"]["nombre"], n["nakshatra"]["arbol"]
    ('Ashlesha', 'Nagkesar')
    >>> zodiaco.rasgos_de("horoscopo", "olivo", "es")
    'Equilibrio, sabiduría, paz'
    >>> zodiaco.camino_de_vida(datetime.date(1990, 4, 3)), zodiaco.camino_de_vida(datetime.date(1980, 1, 19))
    (8, 11)
    >>> zodiaco.anio_personal(datetime.date(1990, 4, 3), 2026), zodiaco.rasgos_de_numero(11, "es")
    (8, 'Intuición, inspiración, idealismo')

Este archivo es la fachada: junta las consultas, que están en zodiaco_nucleo/, un módulo por tema.
Hay un port a PHP en php/, con los mismos temas, que da las mismas respuestas (datos/vectores.json las fija).

Las funciones devuelven copias de los diccionarios de los datos (con nombres y descripciones en los
30 idiomas), así que puedes modificarlas, y lanzan excepción ante una entrada no válida. Solo usa la biblioteca estándar.
"""
from zodiaco_nucleo.arboles import (  # noqa: F401
    SISTEMAS_DE_ARBOLES, _campo_clave_de, _entradas_de, arbol_celta, arbol_de_fecha, rasgos_de,
)
from zodiaco_nucleo.calendario import HORA_DE_CHINA, _dd_mm, _dia_de, _dia_del_anio, _en_rango, _mes_dia, _mes_dia_del_dia  # noqa: F401
from zodiaco_nucleo.chino import (  # noqa: F401
    _animal_chino, animal_chino, animal_chino_de_fecha, anios_del_animal, nombre_del_anio,
)
from zodiaco_nucleo.compatibilidad import AFINIDADES, compatibilidad  # noqa: F401
from zodiaco_nucleo.datos import (  # noqa: F401
    ANIO_NUEVO, ARBOLES, DATOS, ESPIRITUS, NUMEROLOGIA, _copia, _signos_de, cargar_arboles, cargar_datos,
    cargar_espiritus, cargar_numerologia, fechas_anio_nuevo, revision, version,
)
from zodiaco_nucleo.espiritus import (  # noqa: F401
    CHOROS, COROS, RANGOS, TIPOS_DE_ESPIRITU, _LISTAS, _coro_de, angel_de_fecha, clave_de_nombre, cualidades_de, demonio_de_fecha,
    _nombres_de, espiritu_por_nombre, tramos_de_espiritus,
)
from zodiaco_nucleo.frases import _frase, mayuscula_inicial  # noqa: F401
from zodiaco_nucleo.luna import longitud_de_la_luna, nakshatra_de_instante  # noqa: F401
from zodiaco_nucleo.numerologia import (  # noqa: F401
    NUMEROS_MAESTROS, anio_personal, camino_de_vida, rasgos_de_numero, reducir_numero,
)
from zodiaco_nucleo.occidental import SISTEMAS, cuspide, es_cuspide, signo_occidental  # noqa: F401
from zodiaco_nucleo.validacion import _es_entero  # noqa: F401
from zodiaco_nucleo.tramos import ORDEN_CALDEO, decanato, regentes_de_decanatos, tramos_de_decanatos  # noqa: F401
