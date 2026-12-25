"""Los archivos de datos/, leídos una sola vez."""
import datetime
import json
from functools import lru_cache
from pathlib import Path

from .validacion import _exigir_idioma

_CARPETA = Path(__file__).resolve().parent.parent / "datos"
DATOS = _CARPETA / "signos.json"
ANIO_NUEVO = _CARPETA / "anio-nuevo-lunar.json"
ESPIRITUS = _CARPETA / "espiritus.json"
ARBOLES = _CARPETA / "arboles.json"
NUMEROLOGIA = _CARPETA / "numerologia.json"


def _cargar_json(ruta):
    with ruta.open(encoding="utf-8") as f:
        return json.load(f)


def _copia(x):
    """Una copia de un valor de los datos (diccionarios, listas y tuplas de números y textos, como un JSON).

    Las consultas devuelven copias de los datos, no los datos: así quien modifique lo que recibe no corrompe las
    respuestas siguientes. Las cargar_*() sí devuelven los datos compartidos: no los modifiques. Es unas 3 veces
    más rápida que copy.deepcopy(), que lleva una tabla de memoria que estos datos (sin ciclos) no necesitan.
    """
    if isinstance(x, dict):
        return {k: _copia(v) for k, v in x.items()}
    if isinstance(x, (list, tuple)):
        return type(x)(_copia(v) for v in x)
    return x


@lru_cache(maxsize=1)
def cargar_datos():
    """Lee datos/signos.json una sola vez. Lo comparten todas las consultas: no lo modifiques."""
    return _cargar_json(DATOS)


@lru_cache(maxsize=1)
def _fechas_anio_nuevo():
    return {int(a): datetime.date.fromisoformat(d) for a, d in _cargar_json(ANIO_NUEVO)["fechas"].items()}


def fechas_anio_nuevo():
    """{año: fecha del Año Nuevo lunar} desde datos/anio-nuevo-lunar.json (1900–2099)."""
    return dict(_fechas_anio_nuevo())


def version(datos=None):
    """La versión de los datos (X.Y.Z, la de CHANGELOG.md)."""
    return (datos or cargar_datos())["version"]


def revision(idioma, datos=None):
    """El estado de revisión de las traducciones de un idioma: {"estado": "sin_revisar"} o
    {"estado": "revisado", "por": …, "fecha": "AAAA-MM-DD"}."""
    datos = datos or cargar_datos()
    _exigir_idioma(idioma, datos["revision"])
    return _copia(datos["revision"][idioma])


@lru_cache(maxsize=1)
def cargar_espiritus():
    """Lee datos/espiritus.json una sola vez: los 72 ángeles y los 72 demonios, con sus cualidades. No lo modifiques."""
    return _cargar_json(ESPIRITUS)


@lru_cache(maxsize=1)
def cargar_arboles():
    """Lee datos/arboles.json una sola vez: el calendario celta, el horóscopo de los árboles y los de los nakshatras. No lo modifiques."""
    return _cargar_json(ARBOLES)


@lru_cache(maxsize=1)
def cargar_numerologia():
    """Lee datos/numerologia.json una sola vez: los 12 números del camino de vida (1–9, 11, 22 y 33) y sus rasgos. No lo modifiques."""
    return _cargar_json(NUMEROLOGIA)


def _signos_de(tipo, datos):
    """Los 12 signos de un tipo ("occidental" o "chino"), en el orden de los datos."""
    return [s for s in datos["signos"] if s["tipo"] == tipo]


def _posicion_de(id_signo, tipo, datos):
    """La posición (0 a 11) de un signo entre los de su tipo, o None si no hay ninguno con ese id."""
    return next((k for k, s in enumerate(_signos_de(tipo, datos)) if s["id"] == id_signo), None)


def _exigir_posicion(id_signo, tipo, datos):
    """Como _posicion_de(), pero un id que no es de ese tipo lanza ValueError."""
    posicion = _posicion_de(id_signo, tipo, datos)
    if posicion is None:
        raise ValueError(f"{'animal' if tipo == 'chino' else 'signo occidental'} desconocido: {id_signo!r}")
    return posicion
