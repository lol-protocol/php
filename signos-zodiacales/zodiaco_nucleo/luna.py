"""Dónde está la Luna, y su nakshatra (mansión lunar)."""
import datetime
import math

from .datos import _copia, cargar_arboles

# El día juliano de J2000.0 (1/01/2000 a las 12:00), desde donde cuentan las dos series.
_J2000 = 2451545.0

# Ayanamsa de Lahiri (la distancia entre el zodiaco tropical y el sideral): 23°51′11″ en J2000.0 y unos 50,29″ al año.
_AYANAMSA_J2000 = 23.85306
_AYANAMSA_POR_ANIO = 50.29 / 3600

# Términos principales de la longitud de la Luna (Meeus, «Astronomical Algorithms», cap. 47):
# (D, M, M', F, coeficiente en millonésimas de grado). D es la elongación media; M y M', las anomalías medias del
# Sol y de la Luna; F, el argumento de latitud.
_TERMINOS_LUNARES = (
    (0, 0, 1, 0, 6288774), (2, 0, -1, 0, 1274027), (2, 0, 0, 0, 658314), (0, 0, 2, 0, 213618),
    (0, 1, 0, 0, -185116), (0, 0, 0, 2, -114332), (2, 0, -2, 0, 58793), (2, -1, -1, 0, 57066),
    (2, 0, 1, 0, 53322), (2, -1, 0, 0, 45758), (0, 1, -1, 0, -40923), (1, 0, 0, 0, -34720),
    (0, 1, 1, 0, -30383), (2, 0, 0, -2, 15327), (0, 0, 1, 2, -12528), (0, 0, 1, -2, 10980),
    (4, 0, -1, 0, 10675), (0, 0, 3, 0, 10034), (4, 0, -2, 0, 8548), (2, 1, -1, 0, -7888),
    (2, 1, 0, 0, -6766), (1, 0, -1, 0, -5163), (1, 1, 0, 0, 4987), (2, -1, 1, 0, 4036),
    (2, 0, 2, 0, 3994), (4, 0, 0, 0, 3861), (2, 0, -3, 0, 3665), (0, 1, -2, 0, -2689),
    (2, 0, -1, 2, -2602), (2, -1, -2, 0, 2390), (1, 0, 1, 0, -2348), (2, -2, 0, 0, 2236),
)


def _modulo_360(grados):
    """Los grados llevados a [0, 360). Con un negativo diminuto, el % da 360.0 justo por redondeo: es 0."""
    resto = grados % 360.0
    return 0.0 if resto >= 360.0 else resto


def _dia_juliano(instante):
    if not isinstance(instante, datetime.date):
        raise TypeError(f"instante debe ser datetime.date o datetime.datetime, no {type(instante).__name__}")
    if not isinstance(instante, datetime.datetime):
        instante = datetime.datetime(instante.year, instante.month, instante.day, 12, tzinfo=datetime.timezone.utc)
    elif instante.tzinfo is None:
        instante = instante.replace(tzinfo=datetime.timezone.utc)
    return instante.timestamp() / 86400 + 2440587.5


def _posicion_del_nakshatra(sideral):
    """La posición (0 a 26) del nakshatra de una longitud sideral. Se multiplica antes de dividir: con `// (360 / 27)`,
    una longitud justo en el límite (240°) daba el nakshatra anterior por redondeo."""
    return int(sideral * 27 / 360)


def longitud_de_la_luna(instante):
    """La longitud eclíptica tropical de la Luna, en grados (0 a 360), en un instante.

    Es la serie abreviada de Meeus (32 términos): comparada con una efeméride real entre 1900 y 2100, no se
    aleja más de 0,05° (unos 4 minutos de movimiento de la Luna). Un `date` se toma a las 12:00 UTC y un
    `datetime` sin huso, como UTC. No corrige la diferencia entre el tiempo universal y el terrestre (≈ 1 minuto).
    """
    t = (_dia_juliano(instante) - _J2000) / 36525.0
    media = 218.3164477 + 481267.88123421 * t - 0.0015786 * t * t
    d = math.radians(297.8501921 + 445267.1114034 * t - 0.0018819 * t * t)
    m = math.radians(357.5291092 + 35999.0502909 * t - 0.0001536 * t * t)
    mp = math.radians(134.9633964 + 477198.8675055 * t + 0.0087414 * t * t)
    f = math.radians(93.2720950 + 483202.0175233 * t - 0.0036539 * t * t)
    e = 1 - 0.002516 * t - 0.0000074 * t * t
    suma = sum(c * e ** abs(cm) * math.sin(cd * d + cm * m + cmp_ * mp + cf * f) for cd, cm, cmp_, cf, c in _TERMINOS_LUNARES)
    a1 = math.radians(119.75 + 131.849 * t)
    a2 = math.radians(53.09 + 479264.290 * t)
    suma += 3958 * math.sin(a1) + 1962 * math.sin(math.radians(media) - f) + 318 * math.sin(a2)
    return _modulo_360(media + suma / 1e6)


def nakshatra_de_instante(instante):
    """El nakshatra (mansión lunar) por el que pasa la Luna en un instante, y su árbol (zodiaco sideral, Lahiri).

    Devuelve {"nakshatra": …, "longitud_sideral": grados}. La Luna cambia de nakshatra casi cada día, así que
    **la fecha no basta**: con un `date` se usa el mediodía UTC y puede salir el nakshatra del día anterior o
    del siguiente. Para una persona, hace falta el instante del nacimiento (con su huso horario).
    """
    jd = _dia_juliano(instante)
    sideral = _modulo_360(longitud_de_la_luna(instante) - (_AYANAMSA_J2000 + (jd - _J2000) / 365.25 * _AYANAMSA_POR_ANIO))
    return _copia({"nakshatra": cargar_arboles()["nakshatras"][_posicion_del_nakshatra(sideral)], "longitud_sideral": sideral})
