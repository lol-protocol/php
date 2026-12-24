"""Lee y valida una petición WSGI al etiquetador: el cuerpo (con su límite), la URL y los campos."""
import json
from http import HTTPStatus
from urllib.parse import parse_qsl

MAX_BYTES = 100_000
FORMATOS = ("json", "conllu")
CAMPOS = {"texto", "idioma", "lexico", "formato"}
LEXICO_INVALIDO = "«lexico» tiene que ser true o false"


class ErrorPeticion(Exception):
    """Un error de la petición: se responde con `estado` y el mensaje, en JSON."""

    def __init__(self, estado, mensaje, cabeceras=()):
        super().__init__(mensaje)
        self.estado = HTTPStatus(estado)
        self.mensaje = mensaje
        self.cabeceras = list(cabeceras)


def _consulta(cadena):
    try:
        pares = parse_qsl(cadena, keep_blank_values=True, strict_parsing=bool(cadena), errors="strict")
    except (ValueError, UnicodeDecodeError):
        raise ErrorPeticion(400, "la URL tiene parámetros mal escritos") from None
    datos = {}
    for clave, valor in pares:
        if clave in datos:
            raise ErrorPeticion(400, f"el parámetro {clave} está repetido")
        datos[clave] = valor
    return datos


def _booleano(valor):
    v = valor.strip().lower()
    if v in ("1", "true", "si", "sí"):
        return True
    if v in ("0", "false", "no"):
        return False
    raise ErrorPeticion(400, LEXICO_INVALIDO)


def leer_cuerpo(entorno, maximo):
    bruto = entorno.get("CONTENT_LENGTH") or ""
    if bruto.strip():
        try:
            largo = int(bruto)
        except ValueError:
            raise ErrorPeticion(400, "Content-Length no es un número") from None
        if largo < 0:
            raise ErrorPeticion(400, "Content-Length no es válido")
        if largo > maximo:
            raise ErrorPeticion(413, f"el cuerpo pasa del máximo de {maximo} bytes")
        cuerpo = entorno["wsgi.input"].read(largo)
    else:
        # Sin Content-Length (envío por partes): se lee hasta el máximo y un byte más.
        cuerpo = entorno["wsgi.input"].read(maximo + 1)
        if len(cuerpo) > maximo:
            raise ErrorPeticion(413, f"el cuerpo pasa del máximo de {maximo} bytes")
    try:
        return cuerpo.decode("utf-8")
    except UnicodeDecodeError:
        raise ErrorPeticion(400, "el cuerpo no es UTF-8 válido") from None


def leer_peticion(entorno, max_bytes, idiomas, predeterminado):
    tipo = (entorno.get("CONTENT_TYPE") or "").split(";")[0].strip().lower()
    consulta = _consulta(entorno.get("QUERY_STRING", ""))
    if tipo == "application/json":
        try:
            datos = json.loads(leer_cuerpo(entorno, max_bytes))
        except json.JSONDecodeError as e:
            raise ErrorPeticion(400, f"el JSON no es válido: {e.msg} (línea {e.lineno}, columna {e.colno})") from None
        except RecursionError:
            # [[[[… con miles de niveles agota la pila de Python: es un error de la petición, no un 500
            raise ErrorPeticion(400, "el JSON tiene demasiados niveles anidados") from None
        if not isinstance(datos, dict):
            raise ErrorPeticion(400, "el JSON tiene que ser un objeto, como {\"texto\": \"…\"}")
        sobran = sorted(set(datos) - CAMPOS)
        if sobran:
            raise ErrorPeticion(400, f"campos desconocidos: {', '.join(sobran)} (se aceptan {', '.join(sorted(CAMPOS))})")
        if consulta:
            raise ErrorPeticion(400, "con JSON, las opciones van en el cuerpo, no en la URL")
    elif tipo == "text/plain":
        sobran = sorted(set(consulta) - (CAMPOS - {"texto"}))
        if sobran:
            raise ErrorPeticion(400, f"parámetros desconocidos: {', '.join(sobran)} (el texto va en el cuerpo)")
        datos = dict(consulta)
        if "lexico" in datos:
            datos["lexico"] = _booleano(datos["lexico"])
        datos["texto"] = leer_cuerpo(entorno, max_bytes)
    else:
        raise ErrorPeticion(415, "envía Content-Type: application/json o text/plain")

    texto = datos.get("texto")
    if not isinstance(texto, str):
        raise ErrorPeticion(400, "falta «texto», que tiene que ser una cadena")
    idioma = datos.get("idioma", predeterminado)
    if not isinstance(idioma, str) or idioma not in idiomas:
        raise ErrorPeticion(400, f"idioma desconocido: {idioma!r} (hay {', '.join(idiomas)}; "
                                 "los códigos son ISO 639-3, de tres letras)")
    lexico = datos.get("lexico", True)
    if not isinstance(lexico, bool):
        raise ErrorPeticion(400, LEXICO_INVALIDO)
    formato = datos.get("formato", "json")
    if formato not in FORMATOS:
        raise ErrorPeticion(400, f"formato desconocido: {formato!r} (hay {', '.join(FORMATOS)})")
    return {"texto": texto, "idioma": idioma, "lexico": lexico, "formato": formato}
