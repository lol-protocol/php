"""El bucle de piezas: reutiliza de la caché lo que no cambió y rehace el resto."""
from dataclasses import dataclass, field

from PIL import Image

from qa import ESCALA_MINIATURA, MIN_CONTRASTE_TEXTO
from nucleo.piezas import id_de_pieza, recorrer
from nucleo.render_raster import a_imagen
from nucleo.escena import ALTO, ANCHO, ESCALA_REVISION
from . import ajustes
from .ajustes import MAX_INTENTOS
from .cache import reutilizable, rutas_de_cache, guardar_cache_mezclando
from .claves import huella_a_texto, huella_de_texto, clave_pieza
from .navegador import imagen_para_revision
from .pieza import escribir
from .seleccion import huellas_del_movimiento, elegir_pieza


@dataclass
class Lote:
    """Lo que produce una ejecución: las entradas, sus archivos e imágenes, y los avisos."""
    generados: list = field(default_factory=list)
    rutas: dict = field(default_factory=dict)
    huellas: dict = field(default_factory=dict)
    miniaturas: dict = field(default_factory=dict)
    revisiones: dict = field(default_factory=dict)
    rehechas: list = field(default_factory=list)
    nueva_cache: dict = field(default_factory=dict)
    avisos_texto: list = field(default_factory=list)
    con_velo: list = field(default_factory=list)
    fallidas: list = field(default_factory=list)  # sin semilla válida: su entrada no tiene franja ni contraste


def _reutilizar(lote, hit, ident, mini_ruta, rev_ruta):
    entrada, h = hit["entrada"], huella_de_texto(hit["huella"])
    lote.miniaturas[ident], lote.revisiones[ident] = Image.open(mini_ruta).copy(), Image.open(rev_ruta).copy()
    lote.rutas[ident] = ajustes.RAIZ / entrada["archivo"]
    return entrada, h


def _rehacer(lote, config, mov, autor, v, animos, previas, ident, mini_ruta, rev_ruta):
    entrada, esc, h, intento, problema = elegir_pieza(config, mov, autor, v, animos, previas)
    if problema:
        lote.fallidas.append(ident)
        print(f"  ✗ {ident}: {problema} tras {MAX_INTENTOS} reintentos de semilla")
    if intento:
        print(f"  ↻ {ident}: semilla cambiada {intento}× (duplicado visual, motivo invisible o sin hueco para el texto)")
    lote.rutas[ident] = escribir(entrada, esc)
    lote.miniaturas[ident] = a_imagen(esc, ESCALA_MINIATURA)
    img = imagen_para_revision(entrada, esc, lote.rutas[ident])  # QA con Chromium: solo lo rehecho
    lote.revisiones[ident] = img.resize((round(ANCHO * ESCALA_REVISION), round(ALTO * ESCALA_REVISION)),
                                        Image.Resampling.LANCZOS)
    mini_ruta.parent.mkdir(parents=True, exist_ok=True)
    rev_ruta.parent.mkdir(parents=True, exist_ok=True)
    lote.miniaturas[ident].save(mini_ruta)
    lote.revisiones[ident].save(rev_ruta)
    lote.rehechas.append(ident)
    return entrada, h


def procesar_piezas(config, filtro, animos, ids_movimientos, propios, cache, gen):
    """Recorre las obras (todas, o las de un movimiento) y devuelve el `Lote` resultante."""
    lote = Lote()
    for mov, autor, v in recorrer(config, filtro):
        ident = id_de_pieza(mov["id"], autor["id"], v)
        # Los duplicados se comparan dentro de cada movimiento, así el resultado
        # no depende de qué movimientos se generen en la misma ejecución.
        previas = huellas_del_movimiento(lote.huellas, mov["id"], ids_movimientos)
        clave = clave_pieza(gen, config, mov, autor, v, animos, previas)
        hit = cache.get(ident)
        mini_ruta, rev_ruta = rutas_de_cache(ident)
        if reutilizable(hit, clave):
            entrada, h = _reutilizar(lote, hit, ident, mini_ruta, rev_ruta)
        else:
            entrada, h = _rehacer(lote, config, mov, autor, v, animos, previas, ident, mini_ruta, rev_ruta)
        if ident not in lote.fallidas:  # una pieza fallida no se guarda: la próxima ejecución la daría por buena
            lote.nueva_cache[ident] = {"clave": clave, "huella": huella_a_texto(h), "entrada": entrada}
        if lote.rehechas[-1:] == [ident] and len(lote.rehechas) % 25 == 0:  # guardado periódico: una interrupción no pierde lo hecho
            previa = {k: x for k, x in cache.items() if x["entrada"]["movimiento"] in propios}
            guardar_cache_mezclando({**previa, **lote.nueva_cache}, propios)
        if ident not in lote.fallidas and entrada["contraste_texto"] < MIN_CONTRASTE_TEXTO:
            lote.avisos_texto.append(f"{ident}: franja a {entrada['contraste_texto']}:1 incluso con velo {entrada['velo']}")
        if entrada.get("velo"):
            lote.con_velo.append(ident)
        lote.huellas[ident] = h
        lote.generados.append(entrada)
    return lote
