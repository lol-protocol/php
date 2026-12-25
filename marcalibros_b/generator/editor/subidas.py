"""Subidas: límites y cuotas, y la recodificación segura de una imagen (siempre a JPEG)."""
import io

import numpy as np
from PIL import Image, ImageOps


MAX_BYTES = 5 * 1024 * 1024          # tamaño del archivo subido


MAX_PIXELES = 24_000_000             # ancho × alto, comprobado antes de decodificar


MAX_LADO = 8000


MIN_ANCHO, MIN_ALTO = 50, 350         # el recorte 1:7 más pequeño (diseno.schema.json)


LADO_MAXIMO_GUARDADO = 4000          # se reduce al recodificar


CUOTA_IMAGENES = 50                  # por usuario


CUOTA_BYTES = 100 * 1024 * 1024      # por usuario, ya recodificado


FORMATOS = {"JPEG", "PNG", "WEBP"}


class ErrorEditor(ValueError):
    """Entrada rechazada; el mensaje se puede mostrar al usuario."""


def firma_de_imagen(datos):
    if datos[:3] == b"\xff\xd8\xff":
        return "JPEG"
    if datos[:8] == b"\x89PNG\r\n\x1a\n":
        return "PNG"
    if datos[:4] == b"RIFF" and datos[8:12] == b"WEBP":
        return "WEBP"
    return None


def a_jpeg(img, calidad=85):
    """Los bytes JPEG de una imagen, sin exif, sin icc y sin comentarios."""
    salida = io.BytesIO()
    img.save(salida, "JPEG", quality=calidad, optimize=True)
    return salida.getvalue()


def recodificar(datos):
    """Bytes subidos → bytes JPEG limpios. Lanza ErrorEditor si algo no cuadra."""
    if len(datos) > MAX_BYTES:
        raise ErrorEditor(f"el archivo pesa más de {MAX_BYTES // (1024 * 1024)} MB")
    firma = firma_de_imagen(datos)
    if firma not in FORMATOS:
        raise ErrorEditor("solo se aceptan imágenes JPG, PNG o WebP")
    try:
        im = Image.open(io.BytesIO(datos))
        # las fotos de móvil con varias imágenes (MPO) son JPEG válidos: se usa solo la primera
        if im.format != firma and not (firma == "JPEG" and im.format == "MPO"):
            raise ErrorEditor("el contenido no coincide con su formato")
        ancho, alto = im.size
        if ancho * alto > MAX_PIXELES or max(ancho, alto) > MAX_LADO:
            raise ErrorEditor("la imagen es demasiado grande")
        if ancho < MIN_ANCHO or alto < MIN_ALTO:
            raise ErrorEditor(f"la imagen es demasiado pequeña (mínimo {MIN_ANCHO}×{MIN_ALTO})")
        if im.format != "MPO" and getattr(im, "n_frames", 1) > 1:
            raise ErrorEditor("no se aceptan imágenes animadas")
        im.load()
    except ErrorEditor:
        raise
    except Exception as e:  # archivo corrupto, truncado o bomba de descompresión
        raise ErrorEditor("no se pudo leer la imagen") from e
    im = ImageOps.exif_transpose(im)  # aplica la orientación y descarta el resto de metadatos
    if im.mode.startswith("I"):  # 16 bits o enteros: se normaliza a 8 bits en vez de saturar
        a = np.asarray(im, dtype=float)
        a = a / (65535.0 if im.mode.startswith("I;16") or a.max() > 255 else 255.0) * 255.0  # «I» puede traer 8 bits
        im = Image.fromarray(np.clip(a, 0, 255).astype(np.uint8), "L")
    if im.has_transparency_data:  # canal alfa, paleta o el color transparente de un PNG
        im = im.convert("RGBA")
        fondo = Image.new("RGB", im.size, (255, 255, 255))
        fondo.paste(im, mask=im.getchannel("A"))
        im = fondo
    else:
        im = im.convert("RGB")
    im.thumbnail((LADO_MAXIMO_GUARDADO, LADO_MAXIMO_GUARDADO), Image.Resampling.LANCZOS)
    if im.width < MIN_ANCHO or im.height < MIN_ALTO:  # como en la página: ya reducida, no deja un recorte 1:7
        raise ErrorEditor("la imagen es demasiado alargada: al reducirla no cabe el recorte 1:7")
    return a_jpeg(im, calidad=88)
