"""El catálogo de plantillas en forma compacta y los datos del generador (paletas, franja, límites)."""
import editor
import modelo
import plantillas
import qa
from nucleo import regiones as regiones_mod
from nucleo.escena import ALTO, ANCHO, CELDA_REVISION, FRANJA_CENTRAL
from nucleo.rutas import entradas_del_manifest, taxonomia


COLUMNAS = 20  # piezas por fila en cada sprite


# Paletas que ofrece el editor y su nombre en pantalla.
PALETAS_EDITOR = {"atardecer": "Atardecer", "amanecer": "Amanecer", "noche": "Noche", "niebla": "Niebla", "otono": "Otoño",
                  "rosa": "Rosa", "esmeralda": "Esmeralda", "medianoche": "Medianoche", "ceniza": "Ceniza", "dorada": "Dorada",
                  "tempestad": "Tempestad", "cripta": "Cripta"}


CLAVES = {"cielo_alto": "a", "cielo_bajo": "b", "sol": "s", "lejos": "l", "cerca": "c", "figura": "f"}


def paleta_del_editor(nombre, mostrado=None):
    p = plantillas.paleta_legible(nombre)
    return {**({"n": mostrado} if mostrado else {}), **{corto: p[largo] for largo, corto in CLAVES.items()}}


def manifiesto_del_editor():
    return entradas_del_manifest()


def catalogo():
    """Las plantillas del catálogo, en forma compacta. Cada pieza: [id, autor, obra, paleta, composición,
    motivo, género]; su posición dentro de su movimiento es su lugar en el sprite de ese movimiento."""
    config = taxonomia()
    movs = [{"id": m["id"], "nombre": m["nombre"]} for m in config["movimientos"]]
    generos = modelo.cargar_generos()
    lista_generos = [{"id": g["id"], "nombre": g["nombre"]} for g in generos["generos"]]
    indice_genero = {g["id"]: i for i, g in enumerate(lista_generos)}
    regiones = regiones_mod.cargar_regiones()
    lista_zonas = [{"id": z["id"], "nombre": z["nombre"]} for z in regiones["zonas"]]
    indice_zona = {z["id"]: i for i, z in enumerate(lista_zonas)}
    lista_lenguas = [{"id": k, "nombre": v} for k, v in regiones["lenguas"].items()]
    indice_lengua = {lengua["id"]: i for i, lengua in enumerate(lista_lenguas)}
    obras = {(m["id"], a["id"], o["id"]): (a, o) for m in config["movimientos"] for a in m["autores"] for o in a["obras"]}
    autores, piezas, indice_autor = [], [], {}
    for e in manifiesto_del_editor():
        clave = (e["movimiento"], e["autor_id"])
        if clave not in indice_autor:
            indice_autor[clave] = len(autores)
            autores.append({"m": e["movimiento"], "id": e["autor_id"], "nombre": e["autor"],
                            "z": indice_zona[e["zona"]], "l": indice_lengua[e["lengua"]]})
        a, o = obras[(*clave, e["obra_id"])]
        piezas.append([e["id"], indice_autor[clave], e["obra"], e["paleta"], e["arquetipo"], e["motivo"],
                       indice_genero[modelo.genero_de_obra(o, a, generos)]])
    return {"movs": movs, "autores": autores, "generos": lista_generos, "zonas": lista_zonas, "lenguas": lista_lenguas,
            "piezas": piezas}


def datos():
    """Lo que la página necesita saber. Las paletas son las «legibles», como las dibuja el catálogo."""
    paletas = {nombre: paleta_del_editor(nombre, mostrado) for nombre, mostrado in PALETAS_EDITOR.items()}
    cat = catalogo()
    usadas = sorted({p[3] for p in cat["piezas"]} - set(paletas))
    x0, y0, x1, y1 = FRANJA_CENTRAL
    return {
        "ancho": ANCHO,
        "alto": ALTO,
        "paletas": paletas,
        "paletasCatalogo": {nombre: paleta_del_editor(nombre) for nombre in usadas},
        "catalogo": cat,
        "sprites": {"columnas": COLUMNAS, "celda": list(CELDA_REVISION)},
        "franja": {"x0": x0, "y0": y0, "x1": x1, "y1": y1},
        "tonos": qa.TONOS_TEXTO,
        "minContraste": qa.MIN_CONTRASTE_TEXTO,
        "velos": list(qa.OPACIDADES_VELO),
        "maxBytes": editor.MAX_BYTES,
        "maxPixeles": editor.MAX_PIXELES,
        "maxLado": editor.MAX_LADO,
        "minAncho": editor.MIN_ANCHO,
        "minAlto": editor.MIN_ALTO,
        "ladoGuardado": editor.LADO_MAXIMO_GUARDADO,
    }
