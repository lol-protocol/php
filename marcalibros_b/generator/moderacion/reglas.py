"""Las reglas de moderación: qué se rechaza y qué pasa a revisión humana."""
import re
import unicodedata
from datetime import datetime, timezone
from functools import lru_cache

from nucleo.rutas import del_catalogo


class ErrorModeracion(ValueError):
    """Operación no permitida; el mensaje se puede mostrar a quien la pide."""


@lru_cache(maxsize=1)
def reglas():
    return del_catalogo("moderacion.yaml")


ENLACE = re.compile(r"(https?://|www\.|\b[\w-]+\.(com|net|org|es|io|co|mx|ar|cl|me|ly)\b)", re.I)


CORREO = re.compile(r"[\w.+-]+@[\w-]+\.[\w.-]+")


TELEFONO = re.compile(r"(?:\+?\d[\s().-]?){8,}")


# Dos años (1000–2099) unidos por un guion y sin más cifras al lado: «García Lorca (1898-1936)» no es un teléfono.
PERIODO = re.compile(r"(?<![\d+])(?<!\d[\s().-])(?:1\d{3}|20\d{2})\s?[-–—]\s?(?:1\d{3}|20\d{2})(?![\s().-]?\d)")


def ahora_utc():
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def _sin_disfraz(texto):
    """El texto con las letras de ancho completo como normales, las tildes unidas a su letra y sin caracteres invisibles."""
    return "".join(c for c in unicodedata.normalize("NFKC", texto) if unicodedata.category(c) != "Cf")


def revisar_texto(texto):
    """Motivos (ids de regla) por los que un texto del diseño levanta una bandera."""
    r, motivos, escrito = reglas(), [], texto
    texto = _sin_disfraz(texto)  # si no, «mar\u200bcalibros» o «ｍarcalibros» no se reconocen
    if ENLACE.search(CORREO.sub(" ", texto)):  # la parte de dominio de un correo no cuenta como enlace
        motivos.append("enlace")
    if CORREO.search(texto):
        motivos.append("correo")
    if TELEFONO.search(PERIODO.sub(" ", texto)):
        motivos.append("telefono")
    plano = re.sub(r"\s+", " ", texto.lower())
    if any(n.lower() in plano for n in r["nombres_protegidos"]):
        motivos.append("suplantacion")
    if any(re.search(rf"\b{re.escape(p.lower())}\b", plano) for p in r["palabras_bloqueadas"]):
        motivos.append("palabra_bloqueada")
    letras = [c for c in texto if c.isalpha()]
    if len(letras) >= r["mayusculas_minimo"] and all(c.isupper() for c in letras):
        motivos.append("mayusculas")
    if re.search(rf"(.)\1{{{r['repeticion_maxima']},}}", escrito):
        motivos.append("repeticion")
    return motivos


def evaluar(doc, clasificador=None):
    """Veredicto automático de un diseño de usuario: {"veredicto": aprobar | revision | rechazar, "motivos": [...]}.
    `clasificador(doc)` es un gancho opcional (p. ej. un modelo de imágenes) que devuelve motivos extra; sus
    resultados mandan a revisión humana, nunca aprueban ni rechazan solos."""
    r = reglas()
    receta = doc["receta"]
    motivos = []
    t = receta.get("texto")
    if t:
        for campo in (t["frase"], t.get("autor", "")):  # por separado: «Yo» no debe disimular una frase en mayúsculas
            motivos += revisar_texto(campo)
    if receta["fondo"]["tipo"] == "imagen":
        motivos.append("imagen_propia")
    motivos += [m for m in (clasificador(doc) if clasificador else []) if m not in motivos]
    motivos = list(dict.fromkeys(motivos))
    if any(m in r["duras"] for m in motivos):
        return {"veredicto": "rechazar", "motivos": motivos}
    if motivos:  # lo que no es una regla dura (blandas, imagen propia, gancho) lo decide una persona
        return {"veredicto": "revision", "motivos": motivos}
    return {"veredicto": "aprobar", "motivos": []}
