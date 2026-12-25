"""Editor de marcalibros de usuario: subidas seguras y renderizado de recetas.

Dos piezas, pensadas para ejecutarse en el servidor (nunca en el navegador del usuario):

* `AlmacenSubidas.guardar(...)`: acepta solo JPG, PNG y WebP (por contenido, no por nombre ni
  tipo declarado), limita bytes y píxeles antes de decodificar, aplica la orientación EXIF,
  descarta metadatos y animación, y **recodifica siempre a JPEG** con un nombre aleatorio.
  Nunca se conserva el archivo original ni se acepta SVG.
* `renderizar_receta(receta, ...)`: convierte una receta (ver datos/estaticos/esquemas/diseno.schema.json) en una
  imagen 200×1400 (o 400×2800) con el mismo motor que el catálogo. El texto solo se pinta si
  llega a 4,5:1 de contraste; si no, se añade un velo translúcido en la franja.

Cómo servirlo (fuera de este módulo): los archivos de `AlmacenSubidas` se publican desde otro
origen (dominio sin cookies), solo como `<img>`, con `Content-Type: image/jpeg`,
`X-Content-Type-Options: nosniff` y `Content-Disposition: inline`."""
from .subidas import MAX_BYTES, MAX_PIXELES, MAX_LADO, MIN_ANCHO, MIN_ALTO, LADO_MAXIMO_GUARDADO, CUOTA_IMAGENES, CUOTA_BYTES, FORMATOS, ErrorEditor, firma_de_imagen, a_jpeg, recodificar
from .almacen_subidas import AlmacenSubidas
from .fondos import motivos_validos, fondo_generado, fondo_de_pieza, recorte_imagen
from .texto_receta import componer_texto, tono_legible
from .recetas import FRANJA, renderizar_receta

__all__ = ["MAX_BYTES", "MAX_PIXELES", "MAX_LADO", "MIN_ANCHO", "MIN_ALTO", "LADO_MAXIMO_GUARDADO", "CUOTA_IMAGENES", "CUOTA_BYTES", "FORMATOS", "ErrorEditor", "firma_de_imagen", "recodificar", "AlmacenSubidas", "motivos_validos", "fondo_generado", "fondo_de_pieza", "recorte_imagen", "componer_texto", "FRANJA", "renderizar_receta", "tono_legible", "a_jpeg"]
