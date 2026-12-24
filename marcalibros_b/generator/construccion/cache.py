"""La caché incremental: qué se guardó de cada pieza y cómo se escribe sin pisar a otros procesos."""
import json
import os
import time
from contextlib import contextmanager

from nucleo.archivos import escribir_atomico, sha256_de_archivo
from nucleo.rutas import cargar_json

from . import ajustes


def rutas_de_cache(ident):
    return ajustes.SALIDA / ".cache" / "mini" / f"{ident}.png", ajustes.SALIDA / ".cache" / "rev" / f"{ident}.png"


def cargar_cache():
    ruta = ajustes.SALIDA / ".cache" / "piezas.json"
    return cargar_json(ruta) if ruta.exists() else {}


def guardar_cache(cache):
    escribir_atomico(ajustes.SALIDA / ".cache" / "piezas.json", json.dumps(cache, ensure_ascii=False) + "\n")


@contextmanager
def bloqueo_de_cache(espera=0.05, caduca=120):
    """Exclusión mutua entre procesos sobre los archivos compartidos (manifest y caché), para poder generar
    varios movimientos a la vez (generator/bin/construir_paralelo.py). Portátil: un archivo creado con O_EXCL; uno
    de más de `caduca` segundos es de un proceso caído y se retira."""
    ruta = ajustes.SALIDA / ".cache" / "catalogo.lock"
    ruta.parent.mkdir(parents=True, exist_ok=True)
    while True:
        try:
            fd = os.open(ruta, os.O_CREAT | os.O_EXCL | os.O_WRONLY)
            break
        except FileExistsError:
            try:
                if time.time() - ruta.stat().st_mtime > caduca:
                    ruta.unlink()
            except FileNotFoundError:
                pass
            time.sleep(espera)
    try:
        yield
    finally:
        os.close(fd)
        try:
            ruta.unlink()
        except FileNotFoundError:
            pass


def guardar_cache_mezclando(propias, movimientos):
    """Guarda la caché de los `movimientos` de esta ejecución sin pisar los de otros procesos: relee el archivo
    bajo el bloqueo, conserva lo que no es de estos movimientos y pone `propias`."""
    with bloqueo_de_cache():
        ajenas = {k: v for k, v in cargar_cache().items() if v["entrada"]["movimiento"] not in movimientos}
        guardar_cache({**ajenas, **propias})


def reutilizable(hit, clave):
    """La entrada de caché sirve si su clave coincide y los archivos que guardó siguen intactos."""
    if not hit or hit["clave"] != clave:
        return False
    ruta = ajustes.RAIZ / hit["entrada"]["archivo"]
    mini, rev = rutas_de_cache(hit["entrada"]["id"])
    if hit["entrada"]["formato"] == "jpg":
        ruta2 = ajustes.RAIZ / hit["entrada"].get("archivo_2x", "")
        if not ruta2.is_file() or sha256_de_archivo(ruta2) != hit["entrada"].get("sha256_2x"):
            return False
    return (ruta.exists() and mini.exists() and rev.exists()
            and sha256_de_archivo(ruta) == hit["entrada"]["sha256"])
