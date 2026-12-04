"""Las reglas de moderación: qué se rechaza y qué pasa a revisión humana."""
import re
from datetime import datetime, timezone
from functools import lru_cache
from pathlib import Path

import yaml


RAIZ = Path(__file__).resolve().parent.parent.parent


class ErrorModeracion(ValueError):
    """Operación no permitida; el mensaje se puede mostrar a quien la pide."""


@lru_cache(maxsize=1)
def reglas():
    return yaml.safe_load((RAIZ / "catalog" / "moderacion.yaml").read_text(encoding="utf-8"))


ENLACE = re.compile(r"(https?://|www\.|\b[\w-]+\.(com|net|org|es|io|co|mx|ar|cl|me|ly)\b)", re.I)


CORREO = re.compile(r"[\w.+-]+@[\w-]+\.[\w.-]+")


TELEFONO = re.compile(r"(?:\+?\d[\s().-]?){8,}")


def _ahora():
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def revisar_texto(texto):
    """Motivos (ids de regla) por los que un texto del diseño levanta una bandera."""
    r, motivos = reglas(), []
    if ENLACE.search(CORREO.sub(" ", texto)):  # la parte de dominio de un correo no cuenta como enlace
        motivos.append("enlace")
    if CORREO.search(texto):
        motivos.append("correo")
    if TELEFONO.search(texto):
        motivos.append("telefono")
    plano = re.sub(r"\s+", " ", texto.lower())
    if any(n in plano for n in r["nombres_protegidos"]):
        motivos.append("suplantacion")
    if any(re.search(rf"\b{re.escape(p.lower())}\b", plano) for p in r["palabras_bloqueadas"]):
        motivos.append("palabra_bloqueada")
    letras = [c for c in texto if c.isalpha()]
    if len(letras) >= r["mayusculas_minimo"] and all(c.isupper() for c in letras):
        motivos.append("mayusculas")
    if re.search(r"(.)\1{%d,}" % r["repeticion_maxima"], texto):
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
