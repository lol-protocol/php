"""Renderizar una receta (fondo, texto y su legibilidad) con el mismo motor que el catálogo."""
import io

from PIL import Image

import texto as tx
from qa import MIN_CONTRASTE_TEXTO, OPACIDADES_VELO, TONOS_TEXTO, contraste_texto, mejor_texto
from nucleo.render_raster import ESCALA, _pintar_texto, a_imagen
from nucleo.escena import ALTO, ANCHO, FRANJA_CENTRAL

from .fondos import _fondo_de_pieza, _fondo_generado, _recorte_imagen
from .subidas import ErrorEditor


FRANJA = FRANJA_CENTRAL              # misma franja de texto que el catálogo (168×420)


def renderizar_receta(receta, manifiesto, *, usuario, almacen=None, densidad=1):
    """Imagen PIL (200×1400 × densidad) de una receta ya validada con modelo.validar_diseno.
    Devuelve (imagen, info) con info = {"tono", "contraste", "velo"} si hay texto."""
    fondo = receta["fondo"]
    esc = None
    if fondo["tipo"] == "imagen":
        if almacen is None:
            raise ErrorEditor("hace falta el almacén de imágenes")
        base = _recorte_imagen(almacen.ruta(fondo["imagen"], usuario), fondo["recorte"])
        base = base.resize((ANCHO * densidad, ALTO * densidad), Image.Resampling.LANCZOS)
    else:
        esc = (_fondo_de_pieza(fondo["pieza"], manifiesto) if fondo["tipo"] == "plantilla" else
               _fondo_generado("romanticismo", fondo["paleta"], fondo["arquetipo"], fondo.get("motivo", "ninguno"),
                               fondo.get("semilla", 0)))
        base = a_imagen(esc, densidad)
    info = {}
    t = receta.get("texto")
    if t:
        franja = (esc.franja if esc is not None and esc.franja else None) or FRANJA
        x0, y0, x1, y1 = franja
        caja = base.crop((x0 * densidad, y0 * densidad, x1 * densidad, y1 * densidad))
        autor = t.get("autor", "")
        bloques, alto = tx.componer(t["frase"], autor, franja)
        if alto > y1 - y0:
            raise ErrorEditor("la frase es demasiado larga para el marcalibros")
        tono, ratio, velo = _tono_legible(caja, t.get("tono"))
        if velo:
            contrario = TONOS_TEXTO["oscuro" if tono == "claro" else "claro"]
            base.paste(Image.blend(caja, Image.new("RGB", caja.size, contrario), velo), (x0 * densidad, y0 * densidad))
        lienzo = _pintar_texto(base.convert("RGBA"), {"bloques": bloques, "color": TONOS_TEXTO[tono]}, densidad / ESCALA)
        base = lienzo.convert("RGB")
        info = {"tono": tono, "contraste": round(ratio, 2), "velo": velo}
    return base, info


def _tono_legible(caja, pedido):
    """(tono, contraste, velo) que llega a 4,5:1 sobre `caja`. Prueba primero el tono pedido (o el mejor),
    sin velo y luego con velo del color contrario; después el otro tono. Si nada llega, error:
    nunca se pinta un texto ilegible."""
    orden = [pedido] if pedido else []
    orden += [t for t in (mejor_texto(caja)[0], "claro", "oscuro") if t not in orden]
    for tono in orden:
        if contraste_texto(caja, tono) >= MIN_CONTRASTE_TEXTO:
            return tono, contraste_texto(caja, tono), 0.0
        contrario = TONOS_TEXTO["oscuro" if tono == "claro" else "claro"]
        for op in OPACIDADES_VELO:
            r = contraste_texto(Image.blend(caja, Image.new("RGB", caja.size, contrario), op), tono)
            if r >= MIN_CONTRASTE_TEXTO:
                return tono, r, op
    raise ErrorEditor("el texto no se puede leer sobre esta imagen; prueba con otra o sin texto")


def a_jpeg(img):
    salida = io.BytesIO()
    img.save(salida, "JPEG", quality=85, optimize=True)  # sin metadatos
    return salida.getvalue()
