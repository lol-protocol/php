"""Hojas de revisión: de miniaturas (por movimiento) y de contacto (por autor)."""
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

from scene import ALTO, ANCHO


def hoja_de_miniaturas(piezas, salida: Path, columnas: int = 20):
    """Tamaño real de lectura (50×350): para juzgar a ojo qué sobrevive al reducir.
    piezas: lista de (etiqueta corta, imagen)."""
    margen, etiqueta = 8, 14
    ancho_i, alto_i = piezas[0][1].size
    filas = (len(piezas) + columnas - 1) // columnas
    hoja = Image.new("RGB", (columnas * (ancho_i + margen) + margen, filas * (alto_i + etiqueta + margen) + margen),
                     (244, 238, 225))
    dibujo = ImageDraw.Draw(hoja)
    try:
        fuente = ImageFont.truetype("DejaVuSans.ttf", 9)
    except OSError:
        fuente = ImageFont.load_default()
    for k, (titulo, img) in enumerate(piezas):
        x = margen + (k % columnas) * (ancho_i + margen)
        y = margen + (k // columnas) * (alto_i + etiqueta + margen)
        dibujo.text((x, y), titulo, fill=(30, 42, 56), font=fuente)
        hoja.paste(img.convert("RGB"), (x, y + etiqueta))
    salida.parent.mkdir(parents=True, exist_ok=True)
    hoja.save(salida, "JPEG", quality=90)


def hoja_de_contacto(piezas, salida: Path, columnas: int = 10, escala: float = 0.4):
    """piezas: lista de (título, imagen completa). Una hoja por autor para revisión humana:
    las piezas en fila (numeradas) y, debajo, la leyenda con el título de cada una."""
    margen, etiqueta, linea = 12, 18, 16
    ancho_i, alto_i = round(ANCHO * escala), round(ALTO * escala)
    filas = (len(piezas) + columnas - 1) // columnas
    leyenda = (len(piezas) + 1) // 2
    ancho = columnas * (ancho_i + margen) + margen
    alto = filas * (alto_i + etiqueta + margen) + margen + leyenda * linea + margen
    hoja = Image.new("RGB", (ancho, alto), (244, 238, 225))
    dibujo = ImageDraw.Draw(hoja)
    try:  # la fuente por defecto de Pillow no dibuja bien las tildes
        fuente = ImageFont.truetype("DejaVuSans.ttf", 12)
    except OSError:
        fuente = ImageFont.load_default()
    for k, (titulo, img) in enumerate(piezas):
        x = margen + (k % columnas) * (ancho_i + margen)
        y = margen + (k // columnas) * (alto_i + etiqueta + margen)
        dibujo.text((x + ancho_i // 2 - 6, y), f"{k + 1:02d}", fill=(30, 42, 56), font=fuente)
        hoja.paste(img.convert("RGB").resize((ancho_i, alto_i), Image.Resampling.LANCZOS), (x, y + etiqueta))
        col, fila = divmod(k, leyenda)
        dibujo.text((margen + col * ancho // 2, filas * (alto_i + etiqueta + margen) + margen + fila * linea),
                    f"{k + 1:02d}  {titulo}", fill=(30, 42, 56), font=fuente)
    salida.parent.mkdir(parents=True, exist_ok=True)
    hoja.save(salida, "JPEG", quality=90)
