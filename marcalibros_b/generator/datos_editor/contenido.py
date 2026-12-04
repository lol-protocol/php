"""El catálogo de plantillas en forma compacta y los datos del generador (paletas, franja, límites)."""
import json
from pathlib import Path

import yaml

import editor
import modelo
import plantillas
import qa
import regiones as regiones_mod
from scene import ALTO, ANCHO, CELDA_REVISION, FRANJA_CENTRAL


RAIZ = Path(__file__).resolve().parent.parent.parent


COLUMNAS = 20  # piezas por fila en cada sprite


# Paletas que ofrece el editor y su nombre en pantalla.
PALETAS_EDITOR = {"atardecer": "Atardecer", "amanecer": "Amanecer", "noche": "Noche", "niebla": "Niebla", "otono": "Otoño",
                  "rosa": "Rosa", "esmeralda": "Esmeralda", "medianoche": "Medianoche", "ceniza": "Ceniza", "dorada": "Dorada",
                  "tempestad": "Tempestad", "cripta": "Cripta"}


CLAVES = {"cielo_alto": "a", "cielo_bajo": "b", "sol": "s", "lejos": "l", "cerca": "c", "figura": "f"}


def _paleta(nombre, mostrado=None):
    p = plantillas.paleta_legible(nombre)
    return {**({"n": mostrado} if mostrado else {}), **{corto: p[largo] for largo, corto in CLAVES.items()}}


def _manifiesto():
    return json.loads((RAIZ / "catalog" / "manifest.json").read_text(encoding="utf-8"))["entradas"]


def catalogo():
    """Las plantillas del catálogo, en forma compacta. Cada pieza: [id, autor, obra, paleta, composición,
    motivo, género]; su posición dentro de su movimiento es su lugar en el sprite de ese movimiento."""
    config = yaml.safe_load((RAIZ / "catalog" / "taxonomia.yaml").read_text(encoding="utf-8"))
    movs = [{"id": m["id"], "nombre": m["nombre"]} for m in config["movimientos"]]
    generos = modelo.cargar_generos()
    lista_generos = [{"id": g["id"], "nombre": g["nombre"]} for g in generos["generos"]]
    indice_genero = {g["id"]: i for i, g in enumerate(lista_generos)}
    regiones = regiones_mod.cargar_regiones()
    lista_zonas = [{"id": z["id"], "nombre": z["nombre"]} for z in regiones["zonas"]]
    indice_zona = {z["id"]: i for i, z in enumerate(lista_zonas)}
    lista_lenguas = [{"id": k, "nombre": v} for k, v in regiones["lenguas"].items()]
    indice_lengua = {l["id"]: i for i, l in enumerate(lista_lenguas)}
    obras = {(m["id"], a["id"], o["id"]): (a, o) for m in config["movimientos"] for a in m["autores"] for o in a["obras"]}
    autores, piezas = [], []
    for e in _manifiesto():
        clave = (e["movimiento"], e["autor_id"])
        if clave not in [(a["m"], a["id"]) for a in autores]:
            autores.append({"m": e["movimiento"], "id": e["autor_id"], "nombre": e["autor"],
                            "z": indice_zona[e["zona"]], "l": indice_lengua[e["lengua"]]})
        autor = next(i for i, a in enumerate(autores) if (a["m"], a["id"]) == clave)
        a, o = obras[(e["movimiento"], e["autor_id"], e["obra_id"])]
        piezas.append([e["id"], autor, e["obra"], e["paleta"], e["arquetipo"], e["motivo"],
                       indice_genero[modelo.genero_de_obra(o, a, generos)]])
    return {"movs": movs, "autores": autores, "generos": lista_generos, "zonas": lista_zonas, "lenguas": lista_lenguas,
            "piezas": piezas}


def datos():
    """Lo que la página necesita saber. Las paletas son las «legibles», como las dibuja el catálogo."""
    paletas = {nombre: _paleta(nombre, mostrado) for nombre, mostrado in PALETAS_EDITOR.items()}
    cat = catalogo()
    usadas = sorted({p[3] for p in cat["piezas"]} - set(paletas))
    x0, y0, x1, y1 = FRANJA_CENTRAL
    return {
        "ancho": ANCHO,
        "alto": ALTO,
        "paletas": paletas,
        "paletasCatalogo": {nombre: _paleta(nombre) for nombre in usadas},
        "catalogo": cat,
        "sprites": {"columnas": COLUMNAS, "celda": list(CELDA_REVISION)},
        "franja": {"x0": x0, "y0": y0, "x1": x1, "y1": y1},
        "tonos": qa.TONOS_TEXTO,
        "minContraste": qa.MIN_CONTRASTE_TEXTO,
        "velos": list(qa.OPACIDADES_VELO),
        "maxBytes": editor.MAX_BYTES,
        "maxPixeles": editor.MAX_PIXELES,
        "ladoGuardado": editor.LADO_MAXIMO_GUARDADO,
    }
