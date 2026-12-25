"""Renderizar una receta (fondo, texto y su legibilidad) con el mismo motor que el catálogo."""
from PIL import Image

from qa import TONOS_TEXTO
from nucleo.render_raster import ESCALA, pintar_texto, a_imagen
from nucleo.escena import ALTO, ANCHO, FRANJA_CENTRAL

from .fondos import fondo_de_pieza, fondo_generado, recorte_imagen
from .subidas import ErrorEditor
from .texto_receta import componer_texto, con_velo, tono_legible


FRANJA = FRANJA_CENTRAL              # misma franja de texto que el catálogo (168×420)


def renderizar_receta(receta, manifiesto, *, usuario, almacen=None, densidad=1):
    """Imagen PIL (200×1400 × densidad) de una receta ya validada con modelo.validar_diseno.
    Devuelve (imagen, info) con info = {"tono", "contraste", "velo"} si hay texto."""
    fondo = receta["fondo"]
    esc = None
    if fondo["tipo"] == "imagen":
        if almacen is None:
            raise ErrorEditor("hace falta el almacén de imágenes")
        base = recorte_imagen(almacen.ruta(fondo["imagen"], usuario), fondo["recorte"])
        base = base.resize((ANCHO * densidad, ALTO * densidad), Image.Resampling.LANCZOS)
    else:
        esc = (fondo_de_pieza(fondo["pieza"], manifiesto) if fondo["tipo"] == "plantilla" else
               fondo_generado("romanticismo", fondo["paleta"], fondo["arquetipo"], fondo.get("motivo", "ninguno"),
                               fondo.get("semilla", 0)))
        base = a_imagen(esc, densidad)
    info = {}
    t = receta.get("texto")
    if t:
        franja = (esc.franja if esc is not None else None) or FRANJA
        bloques = componer_texto(t, franja)
        x0, y0, x1, y1 = (v * densidad for v in franja)
        caja = base.crop((x0, y0, x1, y1))
        tono, ratio, velo = tono_legible(caja, t.get("tono"))
        if velo:
            base.paste(con_velo(caja, tono, velo), (x0, y0))
        lienzo = pintar_texto(base.convert("RGBA"), {"bloques": bloques, "color": TONOS_TEXTO[tono]}, densidad / ESCALA)
        base = lienzo.convert("RGB")
        info = {"tono": tono, "contraste": round(ratio, 2), "velo": velo}
    return base, info
