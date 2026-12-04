"""Qué paisaje (arquetipo y paleta) y qué semilla le toca a cada obra."""
import hashlib
import random

import yaml

from plantillas import NOMBRES_ARQUETIPOS

from . import ajustes


def semilla(movimiento, autor, variante, intento=0):
    clave = f"{movimiento}/{autor}/{variante:02d}"
    if intento:
        clave += f"#{intento}"
    return int(hashlib.sha256(clave.encode("utf-8")).hexdigest()[:12], 16)


def cargar_animos():
    return yaml.safe_load((ajustes.CATALOGO / "animos.yaml").read_text(encoding="utf-8"))["animos"]


def recorrer(config, movimiento=None):
    for mov in config["movimientos"]:
        if movimiento and mov["id"] != movimiento:
            continue
        for autor in mov["autores"]:
            for v in range(1, len(autor.get("obras", [])) + 1):
                yield mov, autor, v


def asignar_combinaciones(mov, animos):
    """{(autor_id, variante): (arquetipo, paleta)} para todo un movimiento.
    La paleta sale del ánimo de la obra y el arquetipo de su `escena` (o, si no la
    fija, de una ordenación determinista). Se evita repetir el par arquetipo×paleta
    dentro de un autor (obligatorio si hay hueco) y se prefiere el menos usado
    del movimiento, para que obras de distintos autores no salgan casi iguales."""
    uso, resultado = {}, {}
    for autor in mov["autores"]:
        propios = set()
        for v, obra in enumerate(autor.get("obras", []), 1):
            escenas = [obra["escena"]] if obra.get("escena") else list(NOMBRES_ARQUETIPOS)
            if not obra.get("escena"):
                random.Random(f"{mov['id']}/{autor['id']}/{obra['id']}").shuffle(escenas)
            paletas = list(animos[obra["animo"]])
            giro = int(hashlib.sha256(f"{mov['id']}/{autor['id']}/{obra['id']}".encode()).hexdigest()[:6], 16) % len(paletas)
            paletas = paletas[giro:] + paletas[:giro]  # rota para que no todas empiecen por la misma
            pares = [(a, p) for a in escenas for p in paletas]
            libres = [par for par in pares if par not in propios] or pares
            elegido = min(libres, key=lambda par: uso.get(par, 0))  # min es estable: gana el primero
            uso[elegido] = uso.get(elegido, 0) + 1
            propios.add(elegido)
            resultado[(autor["id"], v)] = elegido
    return resultado


_ASIGNACIONES = {}


def combinacion(mov, autor, v, animos):
    """Par (arquetipo, paleta) de la variante v, con la asignación del movimiento en caché
    (se recalcula solo si cambian sus obras o los ánimos)."""
    firma = (mov["id"], tuple((a["id"], tuple((o["id"], o["animo"], o.get("escena")) for o in a.get("obras", [])))
                              for a in mov["autores"]),
             tuple(sorted((k, tuple(p)) for k, p in animos.items())))
    if firma not in _ASIGNACIONES:
        _ASIGNACIONES[firma] = asignar_combinaciones(mov, animos)
    return _ASIGNACIONES[firma][(autor["id"], v)]
