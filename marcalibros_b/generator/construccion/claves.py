"""La clave de cada pieza para la caché: el código que la dibuja, la taxonomía y sus vecinas."""
import base64
import hashlib
import json

import numpy as np

from . import ajustes
from .asignacion import combinacion


# Módulos que dibujan las piezas. Los demás (editor, modelo, marca, revisión, Gutenberg) no cambian el
# catálogo: tocarlos no debe invalidar la caché de las 2000 piezas. tests/catalogo/test_hash_cache.py comprueba
# que esta lista cubre todo lo que bin/construir.py importa.
MODULOS_DE_RENDER = ("bin/construir", "construccion", "nucleo", "plantillas", "qa", "texto")
CATALOGOS_DE_RENDER = ("animos.yaml", "motivos.yaml", "frases.yaml", "escrituras.yaml", "regiones.yaml")


def archivos_de_modulo(modulo):
    """Los .py de un módulo de render: su archivo (bin/construir) o, si es un paquete (plantillas/), todos los suyos."""
    base = ajustes.RAIZ / "generator"
    if (base / f"{modulo}.py").exists():
        return [base / f"{modulo}.py"]
    return sorted(p for p in (base / modulo).rglob("*.py") if "__pycache__" not in p.parts)


def hash_generador():
    """Hash del código que dibuja las piezas, las versiones fijadas, su fuente y los catálogos que lo parametrizan."""
    h = hashlib.sha256()
    for ruta in ([f for m in MODULOS_DE_RENDER for f in archivos_de_modulo(m)]
                 + [ajustes.RAIZ / "generator" / "requirements.txt"]
                 + sorted(ajustes.FUENTES.glob("*.[to]tf"))
                 + [ajustes.CATALOGO / nombre for nombre in CATALOGOS_DE_RENDER]):
        h.update(ruta.relative_to(ajustes.RAIZ).as_posix().encode() + b"\0" + ruta.read_bytes() + b"\0")
    return h.hexdigest()


def huella_a_texto(h):
    return base64.b64encode(np.asarray(h, dtype=np.float32).tobytes()).decode()


def huella_de_texto(t):
    return np.frombuffer(base64.b64decode(t), dtype=np.float32).astype(float)


def hash_previas(previas):
    h = hashlib.sha256()
    for ident in sorted(previas):
        h.update(ident.encode() + b"\0" + np.asarray(previas[ident], dtype=np.float32).tobytes())
    return h.hexdigest()


def clave_pieza(gen, config, mov, autor, v, animos, previas):
    datos = {
        "gen": gen, "mov": mov["id"], "v": v, "obra": autor["obras"][v - 1],
        "autor": {k: autor[k] for k in ("id", "nombre", "epoca", "region")},
        "par": combinacion(mov, autor, v, animos), "variante_jpg": config["variante_jpg"],
        "previas": hash_previas(previas),
    }
    return hashlib.sha256(json.dumps(datos, sort_keys=True, ensure_ascii=False).encode()).hexdigest()
