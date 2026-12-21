#!/usr/bin/env python3
"""API web del etiquetador: recibe texto por HTTP y devuelve cada palabra con su UPOS.

Es una aplicación WSGI con solo la biblioteca estándar: `app` es el objeto que sirve
gunicorn en el VPS (ver api.md), y este archivo, corrido directo, levanta un servidor
de prueba:

    python3 app.py                       # http://127.0.0.1:8000
    python3 app.py --puerto 8080 --host 0.0.0.0

    curl -s http://127.0.0.1:8000/etiquetar -H 'Content-Type: application/json' \\
         -d '{"texto": "Del cielo azul cayó una rosa.", "idioma": "spa"}'

Rutas:

    GET  /            qué hay y dónde está la documentación
    GET  /salud       {"estado": "ok"}: para comprobar que el servicio responde
    GET  /idiomas     los idiomas que se pueden pedir, con el corpus y la licencia de cada modelo
    POST /etiquetar   etiqueta un texto (JSON o texto plano, ver api.md)

Se configura con variables de entorno (todas opcionales):

    ETIQUETADOR_IDIOMAS    códigos separados por comas que se ofrecen (por omisión, todos
                           los que tienen modelo en modelo/); cada uno ocupa hasta unos 70 MB
                           de memoria por proceso desde que se usa por primera vez
    ETIQUETADOR_MAX_BYTES  tamaño máximo del cuerpo de una petición (por omisión 100000)
    ETIQUETADOR_ORIGENES   orígenes a los que se responde con CORS, separados por comas,
                           o «*» para cualquiera (por omisión ninguno: solo el mismo sitio)

No guarda ni registra el texto que recibe.
"""
import argparse
import json
import os
import sys
import threading
import traceback
from http import HTTPStatus
from urllib.parse import parse_qsl
from pathlib import Path

CARPETA = Path(__file__).resolve().parent
if str(CARPETA) not in sys.path:
    sys.path.insert(0, str(CARPETA))

from etiquetador.etiquetador import Etiquetador, a_conllu, a_json  # noqa: E402
from etiquetador.idiomas import IDIOMAS, PREDETERMINADO  # noqa: E402

VERSION_API = "1"
MAX_BYTES = 100_000
FORMATOS = ("json", "conllu")
CAMPOS = {"texto", "idioma", "lexico", "formato"}


class ErrorPeticion(Exception):
    """Un error de la petición: se responde con `estado` y el mensaje, en JSON."""

    def __init__(self, estado, mensaje, cabeceras=()):
        super().__init__(mensaje)
        self.estado = HTTPStatus(estado)
        self.mensaje = mensaje
        self.cabeceras = list(cabeceras)


def _lista(valor):
    return [v.strip() for v in valor.split(",") if v.strip()]


class Configuracion:
    def __init__(self, idiomas=None, max_bytes=MAX_BYTES, origenes=()):
        disponibles = [c for c in IDIOMAS if (CARPETA / "modelo" / IDIOMAS[c].modelo).is_file()]
        if idiomas is None:
            idiomas = disponibles
        desconocidos = [c for c in idiomas if c not in disponibles]
        if desconocidos:
            raise ValueError(f"idiomas sin modelo: {', '.join(desconocidos)} (hay {', '.join(disponibles)})")
        if not idiomas:
            raise ValueError("no hay ningún idioma que ofrecer")
        if max_bytes <= 0:
            raise ValueError("el tamaño máximo tiene que ser mayor que cero")
        self.idiomas = list(idiomas)
        self.max_bytes = max_bytes
        self.origenes = list(origenes)

    @classmethod
    def desde_entorno(cls, entorno=None):
        entorno = os.environ if entorno is None else entorno
        idiomas = _lista(entorno.get("ETIQUETADOR_IDIOMAS", "")) or None
        bruto = entorno.get("ETIQUETADOR_MAX_BYTES", "").strip()
        try:
            max_bytes = int(bruto) if bruto else MAX_BYTES
        except ValueError:
            raise ValueError(f"ETIQUETADOR_MAX_BYTES no es un número: {bruto!r}") from None
        origenes = _lista(entorno.get("ETIQUETADOR_ORIGENES", ""))
        return cls(idiomas, max_bytes, origenes)


class API:
    """La aplicación WSGI. Carga cada modelo la primera vez que se pide y lo guarda."""

    def __init__(self, configuracion=None):
        self.config = configuracion or Configuracion()
        self._modelos = {}
        self._candado = threading.Lock()

    # --- modelos ---

    def etiquetador(self, idioma, lexico=True):
        clave = (idioma, lexico)
        et = self._modelos.get(clave)
        if et is None:
            with self._candado:
                et = self._modelos.get(clave)
                if et is None:
                    et = Etiquetador.cargar(idioma=idioma, usar_lexico=lexico)
                    self._modelos[clave] = et
        return et

    def descripcion_idioma(self, codigo):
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

    # --- WSGI ---

    def __call__(self, entorno, responder):
        metodo = entorno.get("REQUEST_METHOD", "GET").upper()
        ruta = entorno.get("PATH_INFO", "") or "/"
        if len(ruta) > 1:
            ruta = ruta.rstrip("/")
        cabeceras_cors = self.cabeceras_cors(entorno.get("HTTP_ORIGIN"))
        try:
            if metodo == "OPTIONS" and cabeceras_cors:
                return self._responder(responder, HTTPStatus.NO_CONTENT, b"", None,
                                       cabeceras_cors + [
                                           ("Access-Control-Allow-Methods", "GET, POST, OPTIONS"),
                                           ("Access-Control-Allow-Headers", "Content-Type"),
                                           ("Access-Control-Max-Age", "86400"),
                                       ])
            rutas = {
                "/": ("GET", self.inicio),
                "/salud": ("GET", self.salud),
                "/idiomas": ("GET", self.idiomas),
                "/etiquetar": ("POST", self.etiquetar),
            }
            if ruta not in rutas:
                raise ErrorPeticion(404, f"no existe la ruta {ruta}; las rutas están en GET /")
            permitido, accion = rutas[ruta]
            if metodo == "HEAD" and permitido == "GET":
                estado, cuerpo, tipo = accion(entorno)
                return self._responder(responder, estado, b"", tipo, cabeceras_cors, largo=len(cuerpo))
            if metodo != permitido:
                raise ErrorPeticion(405, f"{ruta} solo acepta {permitido}",
                                    [("Allow", permitido + (", HEAD" if permitido == "GET" else ""))])
            estado, cuerpo, tipo = accion(entorno)
        except ErrorPeticion as e:
            estado, cuerpo, tipo = e.estado, _json({"error": e.mensaje}), "application/json"
            cabeceras_cors = cabeceras_cors + e.cabeceras
        except Exception:  # noqa: BLE001 -- nunca se devuelve la traza ni el texto recibido
            entorno["wsgi.errors"].write("etiquetador-pos: error interno al responder\n")
            traceback.print_exc(file=entorno["wsgi.errors"])
            estado, cuerpo, tipo = HTTPStatus.INTERNAL_SERVER_ERROR, _json({"error": "error interno"}), "application/json"
        return self._responder(responder, estado, cuerpo, tipo, cabeceras_cors)

    def _responder(self, responder, estado, cuerpo, tipo, extra, largo=None):
        cabeceras = []
        if tipo:
            cabeceras.append(("Content-Type", f"{tipo}; charset=utf-8"))
        cabeceras.append(("Content-Length", str(len(cuerpo) if largo is None else largo)))
        cabeceras.append(("Cache-Control", "no-store"))
        cabeceras.append(("X-Content-Type-Options", "nosniff"))
        cabeceras.extend(extra)
        responder(f"{estado.value} {estado.phrase}", cabeceras)
        return [cuerpo]

    def cabeceras_cors(self, origen):
        if not origen or not self.config.origenes:
            return []
        if "*" in self.config.origenes:
            return [("Access-Control-Allow-Origin", "*")]
        if origen in self.config.origenes:
            return [("Access-Control-Allow-Origin", origen), ("Vary", "Origin")]
        return [("Vary", "Origin")]

    # --- rutas ---

    def inicio(self, entorno):
        return HTTPStatus.OK, _json({
            "nombre": "etiquetador-pos de Contrastocolor",
            "version_api": VERSION_API,
            "rutas": {
                "GET /salud": "comprueba que el servicio responde",
                "GET /idiomas": "idiomas disponibles, con el corpus y la licencia de cada modelo",
                "POST /etiquetar": "etiqueta un texto: {\"texto\": \"…\", \"idioma\": \"spa\"}",
            },
            "documentacion": "etiquetador-pos/api.md en el repositorio",
        }), "application/json"

    def salud(self, entorno):
        return HTTPStatus.OK, _json({"estado": "ok"}), "application/json"

    def idiomas(self, entorno):
        return HTTPStatus.OK, _json({
            "predeterminado": self.predeterminado,
            "idiomas": [self.descripcion_idioma(c) for c in self.config.idiomas],
        }), "application/json"

    @property
    def predeterminado(self):
        return PREDETERMINADO if PREDETERMINADO in self.config.idiomas else self.config.idiomas[0]

    def etiquetar(self, entorno):
        peticion = self.leer_peticion(entorno)
        idioma = peticion["idioma"]
        et = self.etiquetador(idioma, peticion["lexico"])
        texto = peticion["texto"]
        oraciones = et.oraciones(texto)
        if peticion["formato"] == "conllu":
            return HTTPStatus.OK, a_conllu(oraciones, texto).encode("utf-8"), "text/plain"
        palabras = sum(len(t.palabras) for o in oraciones for t in o)
        return HTTPStatus.OK, _json({
            "idioma": idioma,
            "modelo": {
                "corpus": et.metadatos.get("corpus"),
                "licencia": et.metadatos.get("licencia_corpus"),
                "atribucion": et.metadatos.get("atribucion", IDIOMAS[idioma].cita),
            },
            "lexico_colores": bool(et.lexico),
            "palabras": palabras,
            "oraciones": a_json(oraciones),
        }), "application/json"

    # --- lectura de la petición ---

    def leer_cuerpo(self, entorno):
        bruto = entorno.get("CONTENT_LENGTH") or ""
        maximo = self.config.max_bytes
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

    def leer_peticion(self, entorno):
        tipo = (entorno.get("CONTENT_TYPE") or "").split(";")[0].strip().lower()
        consulta = _consulta(entorno.get("QUERY_STRING", ""))
        if tipo == "application/json":
            try:
                datos = json.loads(self.leer_cuerpo(entorno))
            except json.JSONDecodeError as e:
                raise ErrorPeticion(400, f"el JSON no es válido: {e.msg} (línea {e.lineno}, columna {e.colno})") from None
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
            datos["texto"] = self.leer_cuerpo(entorno)
        else:
            raise ErrorPeticion(415, "envía Content-Type: application/json o text/plain")

        texto = datos.get("texto")
        if not isinstance(texto, str):
            raise ErrorPeticion(400, "falta «texto», que tiene que ser una cadena")
        idioma = datos.get("idioma", self.predeterminado)
        if not isinstance(idioma, str) or idioma not in self.config.idiomas:
            raise ErrorPeticion(400, f"idioma desconocido: {idioma!r} (hay {', '.join(self.config.idiomas)}; "
                                     "los códigos son ISO 639-3, de tres letras)")
        lexico = datos.get("lexico", True)
        if not isinstance(lexico, bool):
            raise ErrorPeticion(400, "«lexico» tiene que ser true o false")
        formato = datos.get("formato", "json")
        if formato not in FORMATOS:
            raise ErrorPeticion(400, f"formato desconocido: {formato!r} (hay {', '.join(FORMATOS)})")
        return {"texto": texto, "idioma": idioma, "lexico": lexico, "formato": formato}


def _json(datos):
    return json.dumps(datos, ensure_ascii=False, separators=(",", ":")).encode("utf-8")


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
    raise ErrorPeticion(400, "«lexico» tiene que ser true o false")


def crear_app(entorno=None):
    return API(Configuracion.desde_entorno(entorno))


app = crear_app()


def main(argv=None):
    from socketserver import ThreadingMixIn
    from wsgiref.simple_server import WSGIRequestHandler, WSGIServer, make_server

    ap = argparse.ArgumentParser(description="Servidor de prueba de la API del etiquetador (no es para producción).")
    ap.add_argument("--host", default="127.0.0.1")
    ap.add_argument("--puerto", type=int, default=8000)
    args = ap.parse_args(argv)

    class Servidor(ThreadingMixIn, WSGIServer):
        daemon_threads = True

    class Registro(WSGIRequestHandler):
        def log_message(self, formato, *datos):  # solo método, ruta y estado: nunca el texto
            sys.stderr.write(f"{self.command} {self.path.split('?')[0]} {datos[1] if len(datos) > 1 else ''}\n")

    with make_server(args.host, args.puerto, app, server_class=Servidor, handler_class=Registro) as servidor:
        print(f"API del etiquetador en http://{args.host}:{args.puerto} (Ctrl+C para salir)", file=sys.stderr)
        try:
            servidor.serve_forever()
        except KeyboardInterrupt:
            pass
    return 0


if __name__ == "__main__":
    sys.exit(main())
