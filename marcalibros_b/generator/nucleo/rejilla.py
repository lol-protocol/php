"""Rejillas de imágenes: cuántas filas hacen falta y la hoja de sprites (la del editor y la de la página de revisión)."""
from PIL import Image


def filas_necesarias(cuantas, columnas):
    """Filas que ocupan `cuantas` imágenes en una rejilla de `columnas`."""
    return (cuantas + columnas - 1) // columnas


def guardar_sprites(ruta, imagenes, celda, columnas):
    """Pega las imágenes (ya del tamaño de `celda`) fila a fila, sin márgenes, y guarda la hoja como JPG."""
    ancho, alto = celda
    hoja = Image.new("RGB", (columnas * ancho, filas_necesarias(len(imagenes), columnas) * alto), (0, 0, 0))
    for k, img in enumerate(imagenes):
        hoja.paste(img, ((k % columnas) * ancho, (k // columnas) * alto))
    hoja.save(ruta, "JPEG", quality=78, optimize=True, progressive=True)
