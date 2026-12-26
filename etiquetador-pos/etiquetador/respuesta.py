"""Arma las respuestas HTTP de la API: el JSON, las cabeceras fijas, CORS y la descripción de cada idioma."""
import json
from http import HTTPStatus

from .idiomas import IDIOMAS


def a_bytes_json(datos):
    return json.dumps(datos, ensure_ascii=False, separators=(",", ":")).encode("utf-8")


def respuesta_json(datos, estado=HTTPStatus.OK):
    """(estado, cuerpo, tipo) de una respuesta JSON, como las que devuelven las rutas."""
    return estado, a_bytes_json(datos), "application/json"


def cabeceras_de_respuesta(cuerpo, tipo, extra, largo=None):
    """Las cabeceras de toda respuesta: tipo, largo (el del cuerpo, salvo en HEAD), sin caché y las `extra`."""
    cabeceras = []
    if tipo:
        cabeceras.append(("Content-Type", f"{tipo}; charset=utf-8"))
    cabeceras.append(("Content-Length", str(len(cuerpo) if largo is None else largo)))
    cabeceras.append(("Cache-Control", "no-store"))
    cabeceras.append(("X-Content-Type-Options", "nosniff"))
    cabeceras.extend(extra)
    return cabeceras


def cabeceras_cors(origenes, origen):
    """Las cabeceras CORS para el `Origin` de la petición, según los orígenes configurados."""
    if not origen or not origenes:
        return []
    if "*" in origenes:
        return [("Access-Control-Allow-Origin", "*")]
    if origen in origenes:
        return [("Access-Control-Allow-Origin", origen), ("Vary", "Origin")]
    return [("Vary", "Origin")]


def descripcion_idioma(codigo):
    """Lo que GET /idiomas dice de un idioma: su corpus, su licencia y si usa el léxico de colores."""
    i = IDIOMAS[codigo]
    return {
        "codigo": i.codigo,
        "nombre": i.nombre,
        "corpus": i.corpus,
        "version_corpus": i.version,
        "licencia": i.licencia,
        "url_licencia": i.url_licencia,
        "atribucion": i.cita,
        "lexico_colores": bool(i.lexico),
    }
