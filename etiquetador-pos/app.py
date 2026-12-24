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
import sys
import threading
import traceback
from http import HTTPStatus
from pathlib import Path

CARPETA = Path(__file__).resolve().parent
if str(CARPETA) not in sys.path:
    sys.path.insert(0, str(CARPETA))

from etiquetador.configuracion import Configuracion  # noqa: E402,F401
from etiquetador.etiquetador import Etiquetador, a_conllu, a_json  # noqa: E402
from etiquetador.idiomas import IDIOMAS, PREDETERMINADO  # noqa: E402
# CAMPOS y FORMATOS: @deprecated desde el 24 dic 2026, este archivo ya no los usa; se siguen
# importando para no romper a quien los tome de app (MAX_BYTES sí lo usan las pruebas).
from etiquetador.peticion import (  # noqa: E402,F401
    CAMPOS, FORMATOS, MAX_BYTES, ErrorPeticion, leer_cuerpo, leer_peticion,
)

VERSION_API = "1"


class API:
    """La aplicación WSGI. Carga cada modelo la primera vez que se pide y lo guarda."""

    def __init__(self, configuracion=None):
        self.config = configuracion or Configuracion()
        self._modelos = {}
        self._candado = threading.Lock()

    # --- modelos ---

    def etiquetador(self, idioma, lexico=True):
        # Un solo modelo por idioma: la variante sin léxico comparte el modelo y el tokenizador
        # (antes se cargaba otra copia entera, y un proceso con los cinco idiomas pasaba de ~280 a ~490 MB).
        et = self._modelos.get(idioma)
        if et is None:
            with self._candado:
                et = self._modelos.get(idioma)
                if et is None:
                    et = Etiquetador.cargar(idioma=idioma, usar_lexico=True)
                    self._modelos[idioma] = et
        return et if lexico else et.sin_lexico()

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
            estado, cuerpo, tipo = _respuesta_json({"error": e.mensaje}, e.estado)
            cabeceras_cors = cabeceras_cors + e.cabeceras
        except Exception:  # noqa: BLE001 -- nunca se devuelve la traza ni el texto recibido
            entorno["wsgi.errors"].write("etiquetador-pos: error interno al responder\n")
            traceback.print_exc(file=entorno["wsgi.errors"])
            estado, cuerpo, tipo = _respuesta_json({"error": "error interno"}, HTTPStatus.INTERNAL_SERVER_ERROR)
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
        return _respuesta_json({
            "nombre": "etiquetador-pos de Contrastocolor",
            "version_api": VERSION_API,
            "rutas": {
                "GET /salud": "comprueba que el servicio responde",
                "GET /idiomas": "idiomas disponibles, con el corpus y la licencia de cada modelo",
                "POST /etiquetar": "etiqueta un texto: {\"texto\": \"…\", \"idioma\": \"spa\"}",
            },
            "documentacion": "etiquetador-pos/api.md en el repositorio",
        })

    def salud(self, entorno):
        return _respuesta_json({"estado": "ok"})

    def idiomas(self, entorno):
        return _respuesta_json({
            "predeterminado": self.predeterminado,
            "idiomas": [self.descripcion_idioma(c) for c in self.config.idiomas],
        })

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
        return _respuesta_json({
            "idioma": idioma,
            "modelo": {
                "corpus": et.metadatos.get("corpus"),
                "licencia": et.metadatos.get("licencia_corpus"),
                "atribucion": et.metadatos.get("atribucion", IDIOMAS[idioma].cita),
            },
            "lexico_colores": bool(et.lexico),
            "palabras": palabras,
            "oraciones": a_json(oraciones),
        })

    # --- lectura de la petición ---

    def leer_cuerpo(self, entorno):
        """@deprecated desde el 24 dic 2026: nada lo llama; leer_peticion() ya lee el cuerpo con el límite."""
        return leer_cuerpo(entorno, self.config.max_bytes)

    def leer_peticion(self, entorno):
        return leer_peticion(entorno, self.config.max_bytes, self.config.idiomas, self.predeterminado)


def _json(datos):
    return json.dumps(datos, ensure_ascii=False, separators=(",", ":")).encode("utf-8")


def _respuesta_json(datos, estado=HTTPStatus.OK):
    """(estado, cuerpo, tipo) de una respuesta JSON, como las que devuelven las rutas."""
    return estado, _json(datos), "application/json"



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
