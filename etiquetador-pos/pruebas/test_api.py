"""La API web (app.py): rutas, validación de la petición, límites, CORS y el servidor de prueba."""
import io
import json
import threading
import unittest
import urllib.error
import urllib.request
from wsgiref.simple_server import WSGIRequestHandler, make_server
from wsgiref.util import setup_testing_defaults

import app as modulo_app
from app import API, Configuracion, crear_app
from etiquetador import Etiquetador
from etiquetador.etiquetador import UPOS, a_json
from etiquetador.idiomas import IDIOMAS


def pedir(api, metodo, ruta, cuerpo=b"", tipo=None, consulta="", cabeceras=None, largo=True):
    entorno = {}
    setup_testing_defaults(entorno)
    entorno.update({
        "REQUEST_METHOD": metodo,
        "PATH_INFO": ruta,
        "QUERY_STRING": consulta,
        "wsgi.input": io.BytesIO(cuerpo),
        "wsgi.errors": io.StringIO(),
    })
    if largo:
        entorno["CONTENT_LENGTH"] = str(len(cuerpo))
    else:
        entorno.pop("CONTENT_LENGTH", None)
    if tipo:
        entorno["CONTENT_TYPE"] = tipo
    for clave, valor in (cabeceras or {}).items():
        entorno["HTTP_" + clave.upper().replace("-", "_")] = valor
    respuesta = {}

    def responder(estado, cabeceras_respuesta):
        respuesta["estado"] = int(estado.split()[0])
        respuesta["cabeceras"] = dict(cabeceras_respuesta)

    respuesta["cuerpo"] = b"".join(api(entorno, responder))
    respuesta["errores"] = entorno["wsgi.errors"].getvalue()
    return respuesta


def pedir_json(api, datos, **kw):
    r = pedir(api, "POST", "/etiquetar", json.dumps(datos).encode("utf-8"), "application/json", **kw)
    es_json = r["cabeceras"].get("Content-Type", "").startswith("application/json")
    r["datos"] = json.loads(r["cuerpo"]) if es_json else None
    return r


class Rutas(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.api = API()

    def test_inicio_salud_e_idiomas(self):
        r = pedir(self.api, "GET", "/")
        self.assertEqual(r["estado"], 200)
        self.assertIn("POST /etiquetar", json.loads(r["cuerpo"])["rutas"])
        r = pedir(self.api, "GET", "/salud")
        self.assertEqual(json.loads(r["cuerpo"]), {"estado": "ok"})
        self.assertEqual(r["cabeceras"]["Content-Type"], "application/json; charset=utf-8")
        self.assertEqual(r["cabeceras"]["Cache-Control"], "no-store")
        r = pedir(self.api, "GET", "/idiomas/")
        datos = json.loads(r["cuerpo"])
        self.assertEqual(datos["predeterminado"], "spa")
        self.assertEqual([i["codigo"] for i in datos["idiomas"]], list(IDIOMAS))
        espanol = datos["idiomas"][0]
        self.assertEqual(espanol["licencia"], "CC BY 4.0")
        self.assertTrue(espanol["lexico_colores"])
        self.assertIn("AnCora", espanol["atribucion"])

    def test_head_no_trae_cuerpo(self):
        r = pedir(self.api, "HEAD", "/salud")
        self.assertEqual(r["estado"], 200)
        self.assertEqual(r["cuerpo"], b"")
        self.assertEqual(r["cabeceras"]["Content-Length"], str(len(b'{"estado":"ok"}')))

    def test_ruta_y_metodo_equivocados(self):
        r = pedir(self.api, "GET", "/nada")
        self.assertEqual(r["estado"], 404)
        self.assertIn("error", json.loads(r["cuerpo"]))
        r = pedir(self.api, "GET", "/etiquetar")
        self.assertEqual(r["estado"], 405)
        self.assertEqual(r["cabeceras"]["Allow"], "POST")
        r = pedir(self.api, "POST", "/salud")
        self.assertEqual(r["estado"], 405)
        self.assertEqual(r["cabeceras"]["Allow"], "GET, HEAD")


class Etiquetar(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.api = API()

    def test_da_lo_mismo_que_la_biblioteca(self):
        texto = "Del cielo azul cayó una rosa. Volvió del mercado para venderlo."
        r = pedir_json(self.api, {"texto": texto})
        self.assertEqual(r["estado"], 200)
        d = r["datos"]
        self.assertEqual(d["idioma"], "spa")
        self.assertEqual(d["modelo"]["corpus"], "UD_Spanish-AnCora")
        self.assertEqual(d["modelo"]["licencia"], "CC BY 4.0")
        self.assertTrue(d["lexico_colores"])
        esperado = a_json(Etiquetador.cargar().oraciones(texto))
        self.assertEqual(d["oraciones"], esperado)
        self.assertEqual(d["palabras"], sum(len(t["palabras"]) for o in esperado for t in o))
        self.assertEqual(len(d["oraciones"]), 2)
        # las posiciones son de caracteres del texto recibido
        for oracion in d["oraciones"]:
            for t in oracion:
                self.assertEqual(texto[t["inicio"]:t["fin"]], t["texto"])
                for p in t["palabras"]:
                    self.assertIn(p["upos"], UPOS)

    def test_todos_los_idiomas(self):
        frases = {
            "spa": "La casa es azul.",
            "eng": "The sky turned pink.",
            "fra": "Le ciel est bleu.",
            "por": "O céu é azul.",
            "deu": "Der Himmel ist blau.",
        }
        self.assertEqual(set(frases), set(IDIOMAS))
        for codigo, frase in frases.items():
            with self.subTest(idioma=codigo):
                r = pedir_json(self.api, {"texto": frase, "idioma": codigo})
                self.assertEqual(r["estado"], 200)
                self.assertEqual(r["datos"]["idioma"], codigo)
                self.assertEqual(r["datos"]["modelo"]["corpus"], IDIOMAS[codigo].corpus)
                ultima = r["datos"]["oraciones"][-1][-1]["palabras"][-1]
                self.assertEqual((ultima["forma"], ultima["upos"]), (".", "PUNCT"))

    def test_sin_lexico(self):
        con = pedir_json(self.api, {"texto": "La falda naranja."})["datos"]
        sin = pedir_json(self.api, {"texto": "La falda naranja.", "lexico": False})["datos"]
        self.assertTrue(con["lexico_colores"])
        self.assertFalse(sin["lexico_colores"])
        origenes = {p["origen"] for o in sin["oraciones"] for t in o for p in t["palabras"]}
        self.assertNotIn("lexico-colores", origenes)

    def test_texto_vacio(self):
        r = pedir_json(self.api, {"texto": ""})
        self.assertEqual(r["estado"], 200)
        self.assertEqual(r["datos"]["oraciones"], [])
        self.assertEqual(r["datos"]["palabras"], 0)

    def test_conllu(self):
        r = pedir_json(self.api, {"texto": "Volvió del mercado.", "formato": "conllu"})
        self.assertEqual(r["estado"], 200)
        self.assertEqual(r["cabeceras"]["Content-Type"], "text/plain; charset=utf-8")
        texto = r["cuerpo"].decode("utf-8")
        self.assertIn("# text = Volvió del mercado.", texto)
        self.assertIn("2-3\tdel\t", texto)

    def test_texto_plano(self):
        r = pedir(self.api, "POST", "/etiquetar", "The sky turned pink.".encode("utf-8"),
                  "text/plain; charset=utf-8", consulta="idioma=eng&lexico=false")
        self.assertEqual(r["estado"], 200)
        d = json.loads(r["cuerpo"])
        self.assertEqual(d["idioma"], "eng")
        self.assertFalse(d["lexico_colores"])
        self.assertEqual(d["oraciones"][0][0]["texto"], "The")

    def test_sin_content_length(self):
        r = pedir(self.api, "POST", "/etiquetar", "Hola, mundo.".encode("utf-8"), "text/plain", largo=False)
        self.assertEqual(r["estado"], 200)
        self.assertEqual(json.loads(r["cuerpo"])["oraciones"][0][0]["texto"], "Hola")

    def test_el_modelo_se_carga_una_vez(self):
        api = API()
        pedir_json(api, {"texto": "Uno."})
        pedir_json(api, {"texto": "Dos."})
        self.assertEqual(list(api._modelos), ["spa"])

    def test_sin_lexico_no_carga_otro_modelo(self):
        api = API()
        pedir_json(api, {"texto": "La falda naranja."})
        pedir_json(api, {"texto": "La falda naranja.", "lexico": False})
        self.assertEqual(list(api._modelos), ["spa"])
        con, sin = api.etiquetador("spa"), api.etiquetador("spa", lexico=False)
        self.assertIs(con.modelo, sin.modelo)
        self.assertIs(con.tokenizador, sin.tokenizador)
        self.assertTrue(con.lexico)
        self.assertFalse(sin.lexico)


class PeticionesMalas(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.api = API(Configuracion(max_bytes=50))

    def error(self, r, estado):
        self.assertEqual(r["estado"], estado, r["cuerpo"])
        self.assertEqual(r["cabeceras"]["Content-Type"], "application/json; charset=utf-8")
        return json.loads(r["cuerpo"])["error"]

    def test_campos(self):
        self.assertIn("falta «texto»", self.error(pedir_json(self.api, {}), 400))
        self.assertIn("falta «texto»", self.error(pedir_json(self.api, {"texto": 3}), 400))
        self.assertIn("ISO 639-3", self.error(pedir_json(self.api, {"texto": "a", "idioma": "es"}), 400))
        self.assertIn("idioma", self.error(pedir_json(self.api, {"texto": "a", "idioma": ["spa"]}), 400))
        self.assertIn("lexico", self.error(pedir_json(self.api, {"texto": "a", "lexico": "no"}), 400))
        self.assertIn("formato", self.error(pedir_json(self.api, {"texto": "a", "formato": "xml"}), 400))
        self.assertIn("textp", self.error(pedir_json(self.api, {"textp": "a"}), 400))
        self.assertIn("objeto", self.error(pedir_json(self.api, ["a"]), 400))

    def test_json_roto_y_codificacion(self):
        r = pedir(self.api, "POST", "/etiquetar", b'{"texto": ', "application/json")
        self.assertIn("JSON no es válido", self.error(r, 400))
        r = pedir(self.api, "POST", "/etiquetar", b'\xff\xfe', "text/plain")
        self.assertIn("UTF-8", self.error(r, 400))
        r = pedir(self.api, "POST", "/etiquetar", b"{}", "application/json", consulta="idioma=spa")
        self.assertIn("en el cuerpo", self.error(r, 400))

    def test_json_muy_anidado(self):
        # Hasta Python 3.13, json agota la pila con miles de niveles y la API respondía 500 «error interno».
        # Desde 3.14 json los lee sin recursión, y el error es otro: en las dos, tiene que ser un 400.
        api = API()  # con el máximo por omisión: el de esta clase (50 bytes) lo cortaría antes
        anidado = b"[" * 40000 + b"]" * 40000
        for cuerpo in (anidado, b'{"texto": ' + anidado + b"}", b"[" * 50000):
            r = pedir(api, "POST", "/etiquetar", cuerpo, "application/json")
            self.assertNotEqual(self.error(r, 400), "error interno")

    def test_tipo_de_contenido(self):
        r = pedir(self.api, "POST", "/etiquetar", b"texto=hola", "application/x-www-form-urlencoded")
        self.assertEqual(self.error(r, 415), "envía Content-Type: application/json o text/plain")
        r = pedir(self.api, "POST", "/etiquetar", b"hola")
        self.error(r, 415)

    def test_texto_en_la_url_no(self):
        # el texto va en el cuerpo: en la URL quedaría en los registros de Nginx
        r = pedir(self.api, "POST", "/etiquetar", b"", "text/plain", consulta="texto=hola")
        self.assertIn("texto va en el cuerpo", self.error(r, 400))
        r = pedir(self.api, "POST", "/etiquetar", b"a", "text/plain", consulta="idioma=spa&idioma=eng")
        self.assertIn("repetido", self.error(r, 400))
        r = pedir(self.api, "POST", "/etiquetar", b"a", "text/plain", consulta="lexico=quizas")
        self.assertIn("lexico", self.error(r, 400))

    def test_tamano_maximo(self):
        grande = ("a" * 60).encode("utf-8")
        r = pedir(self.api, "POST", "/etiquetar", grande, "text/plain")
        self.assertIn("50 bytes", self.error(r, 413))
        r = pedir(self.api, "POST", "/etiquetar", grande, "text/plain", largo=False)
        self.error(r, 413)
        r = pedir(self.api, "POST", "/etiquetar", ("a" * 50).encode("utf-8"), "text/plain")
        self.assertEqual(r["estado"], 200)
        # el máximo es en bytes: 26 «ñ» son 52 bytes
        r = pedir(self.api, "POST", "/etiquetar", ("ñ" * 26).encode("utf-8"), "text/plain")
        self.error(r, 413)

    def test_error_interno_no_muestra_el_texto(self):
        api = API()

        def falla(*a, **kw):
            raise RuntimeError("se rompió")

        api.etiquetador = falla
        r = pedir_json(api, {"texto": "un texto privado"})
        self.assertEqual(self.error(r, 500), "error interno")
        self.assertNotIn("un texto privado", r["errores"])
        self.assertIn("se rompió", r["errores"])


class Configurar(unittest.TestCase):
    def test_por_omision(self):
        c = Configuracion.desde_entorno({})
        self.assertEqual(c.idiomas, list(IDIOMAS))
        self.assertEqual(c.max_bytes, modulo_app.MAX_BYTES)
        self.assertEqual(c.origenes, [])

    def test_variables(self):
        c = Configuracion.desde_entorno({
            "ETIQUETADOR_IDIOMAS": " eng , spa ",
            "ETIQUETADOR_MAX_BYTES": "2000",
            "ETIQUETADOR_ORIGENES": "https://contrastocolor.cl, https://www.contrastocolor.cl",
        })
        self.assertEqual(c.idiomas, ["eng", "spa"])
        self.assertEqual(c.max_bytes, 2000)
        self.assertEqual(c.origenes, ["https://contrastocolor.cl", "https://www.contrastocolor.cl"])

    def test_idioma_restringido(self):
        api = crear_app({"ETIQUETADOR_IDIOMAS": "eng"})
        datos = json.loads(pedir(api, "GET", "/idiomas")["cuerpo"])
        self.assertEqual(datos["predeterminado"], "eng")
        self.assertEqual([i["codigo"] for i in datos["idiomas"]], ["eng"])
        r = pedir_json(api, {"texto": "Hola."})
        self.assertEqual(r["datos"]["idioma"], "eng")
        r = pedir_json(api, {"texto": "Hola.", "idioma": "spa"})
        self.assertEqual(r["estado"], 400)

    def test_valores_malos(self):
        with self.assertRaises(ValueError):
            Configuracion.desde_entorno({"ETIQUETADOR_IDIOMAS": "spa,ara"})
        with self.assertRaises(ValueError):
            Configuracion.desde_entorno({"ETIQUETADOR_MAX_BYTES": "mucho"})
        with self.assertRaises(ValueError):
            Configuracion.desde_entorno({"ETIQUETADOR_MAX_BYTES": "0"})


class Cors(unittest.TestCase):
    def test_sin_origenes_no_hay_cors(self):
        api = API()
        r = pedir(api, "GET", "/salud", cabeceras={"Origin": "https://otro.cl"})
        self.assertNotIn("Access-Control-Allow-Origin", r["cabeceras"])
        r = pedir(api, "OPTIONS", "/etiquetar", cabeceras={"Origin": "https://otro.cl"})
        self.assertEqual(r["estado"], 405)

    def test_origen_permitido(self):
        api = API(Configuracion(origenes=["https://contrastocolor.cl"]))
        r = pedir(api, "OPTIONS", "/etiquetar", cabeceras={"Origin": "https://contrastocolor.cl"})
        self.assertEqual(r["estado"], 204)
        self.assertEqual(r["cabeceras"]["Access-Control-Allow-Origin"], "https://contrastocolor.cl")
        self.assertIn("POST", r["cabeceras"]["Access-Control-Allow-Methods"])
        self.assertEqual(r["cabeceras"]["Access-Control-Allow-Headers"], "Content-Type")
        r = pedir_json(api, {"texto": "Hola."}, cabeceras={"Origin": "https://contrastocolor.cl"})
        self.assertEqual(r["cabeceras"]["Access-Control-Allow-Origin"], "https://contrastocolor.cl")
        self.assertEqual(r["cabeceras"]["Vary"], "Origin")
        r = pedir(api, "GET", "/salud", cabeceras={"Origin": "https://otro.cl"})
        self.assertNotIn("Access-Control-Allow-Origin", r["cabeceras"])

    def test_cualquier_origen(self):
        api = API(Configuracion(origenes=["*"]))
        r = pedir(api, "GET", "/salud", cabeceras={"Origin": "https://otro.cl"})
        self.assertEqual(r["cabeceras"]["Access-Control-Allow-Origin"], "*")


class Silencioso(WSGIRequestHandler):
    def log_message(self, *args):
        pass


class ServidorDePrueba(unittest.TestCase):
    """Por HTTP de verdad, con el mismo objeto `app` que sirve gunicorn."""

    @classmethod
    def setUpClass(cls):
        cls.servidor = make_server("127.0.0.1", 0, modulo_app.app, handler_class=Silencioso)
        cls.hilo = threading.Thread(target=cls.servidor.serve_forever, daemon=True)
        cls.hilo.start()
        cls.base = f"http://127.0.0.1:{cls.servidor.server_port}"

    @classmethod
    def tearDownClass(cls):
        cls.servidor.shutdown()
        cls.servidor.server_close()

    def test_etiquetar_por_http(self):
        cuerpo = json.dumps({"texto": "Me gusta el rosa.", "idioma": "spa"}).encode("utf-8")
        peticion = urllib.request.Request(self.base + "/etiquetar", data=cuerpo,
                                          headers={"Content-Type": "application/json"})
        with urllib.request.urlopen(peticion, timeout=10) as r:
            self.assertEqual(r.status, 200)
            datos = json.load(r)
        rosa = datos["oraciones"][0][3]["palabras"][0]
        self.assertEqual(rosa["forma"], "rosa")
        self.assertEqual(rosa["origen"], "lexico-colores")

    def test_error_por_http(self):
        peticion = urllib.request.Request(self.base + "/etiquetar", data=b"{}",
                                          headers={"Content-Type": "application/json"})
        with self.assertRaises(urllib.error.HTTPError) as e:
            urllib.request.urlopen(peticion, timeout=10)
        self.assertEqual(e.exception.code, 400)
        self.assertIn("texto", json.load(e.exception)["error"])
        e.exception.close()


if __name__ == "__main__":
    unittest.main()
