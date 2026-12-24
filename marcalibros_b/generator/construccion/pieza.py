"""Una pieza: su escena, su entrada del manifest y su archivo."""
from plantillas import CONSTRUCTORES
from nucleo.archivos import sha256_de_archivo
from nucleo.piezas import id_de_pieza
from nucleo.regiones import lengua_de_autor, zona_de_autor
from nucleo.render_raster import a_imagen
from nucleo.render_svg import a_svg
from nucleo.escena import ALTO, ANCHO

from . import ajustes
from .ajustes import DENSIDAD_ALTA, GRANO_JPG, VERSION_GENERADOR
from .asignacion import combinacion, semilla


def _archivo(subcarpeta, ident, extension):
    """La ruta de una pieza como la guarda el manifest: relativa a la raíz del proyecto y con `/`."""
    return (ajustes.SALIDA / subcarpeta / f"{ident}.{extension}").relative_to(ajustes.RAIZ).as_posix()


def construir(config, mov, autor, v, intento=0, animos=None, ocultar_motivo=False):
    s = semilla(mov["id"], autor["id"], v, intento)
    arquetipo, paleta = combinacion(mov, autor, v, animos)
    obra = autor["obras"][v - 1]
    motivo = obra["motivo"]
    formato = "jpg" if v == config["variante_jpg"] else "svg"
    grano = GRANO_JPG if formato == "jpg" else 0.0
    esc = CONSTRUCTORES[mov["id"]](s, paleta, motivo, grano, arquetipo, ocultar_motivo)
    ident = id_de_pieza(mov["id"], autor["id"], v)
    entrada = {
        "id": ident,
        "movimiento": mov["id"],
        "autor": autor["nombre"],
        "autor_id": autor["id"],
        "epoca": autor["epoca"],
        "region": autor["region"],
        "zona": zona_de_autor(autor),
        "lengua": lengua_de_autor(autor),
        "variante": v,
        "obra_id": obra["id"],
        "obra": obra["titulo"],
        "animo": obra["animo"],
        "gutenberg_id": obra["gutenberg"]["id"],
        "gutenberg_estado": obra["gutenberg"]["estado"],
        "formato": formato,
        "motivo": motivo,
        "paleta": paleta,
        "arquetipo": arquetipo,
        "intento": intento,
        "semilla": s,
        "ancho": ANCHO,
        "alto": ALTO,
        "archivo": _archivo(formato, ident, formato),
        "version_generador": VERSION_GENERADOR,
    }
    if formato == "jpg":
        entrada["archivo_2x"] = _archivo("jpg2x", ident, "jpg")
        entrada["ancho_2x"], entrada["alto_2x"] = ANCHO * DENSIDAD_ALTA, ALTO * DENSIDAD_ALTA
    return entrada, esc


def escribir(entrada, esc):
    ruta = ajustes.RAIZ / entrada["archivo"]
    ruta.parent.mkdir(parents=True, exist_ok=True)
    if entrada["formato"] == "svg":
        ruta.write_text(a_svg(esc), encoding="utf-8")
    else:
        a_imagen(esc).save(ruta, "JPEG", quality=85, optimize=True)
        # alta densidad: la misma escena dibujada a 400×2800 (los SVG no lo necesitan: son vectoriales)
        ruta2 = ajustes.RAIZ / entrada["archivo_2x"]
        ruta2.parent.mkdir(parents=True, exist_ok=True)
        a_imagen(esc, DENSIDAD_ALTA).save(ruta2, "JPEG", quality=85, optimize=True)
        entrada["sha256_2x"] = sha256_de_archivo(ruta2)
    entrada["sha256"] = sha256_de_archivo(ruta)
    return ruta
