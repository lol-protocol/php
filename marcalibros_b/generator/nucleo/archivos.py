"""Escribir y comprobar archivos: la escritura atómica y el sha256, una sola vez para la caché, las subidas y los diseños."""
import hashlib
import os


def escribir_atomico(ruta, contenido):
    """Escribe texto o bytes en un archivo temporal y lo renombra: quien lea a la vez ve el contenido viejo o el nuevo,
    nunca uno a medias (con varios procesos generando, un `write_text` deja el archivo vacío un instante)."""
    ruta.parent.mkdir(parents=True, exist_ok=True)
    tmp = ruta.with_name(f"{ruta.name}.{os.getpid()}.tmp")
    if isinstance(contenido, bytes):
        tmp.write_bytes(contenido)
    else:
        tmp.write_text(contenido, encoding="utf-8")
    os.replace(tmp, ruta)


def sha256_de_archivo(ruta):
    return hashlib.sha256(ruta.read_bytes()).hexdigest()
