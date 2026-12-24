"""La línea de marca (logos, iconos, estados vacíos, cabeceras y previews) y sus tokens de color."""
from .svg import numero_svg, rect_svg, documento_svg, texto_svg, colinas_svg, poligono_cerrado, cipres_svg
from .colores import TINTA, PAPEL, ACENTO, PALETA_DE, MIN_ACENTO, acento_sobre_papel, tokens
from .logos import paisaje, tira, libro, etiqueta, logo_simbolo_marcalibros, logo_simbolo_plataforma, logo_horizontal
from .iconos import ICONOS, icono, sprite
from .pantallas import linea_de_suelo, caja_punteada, estado, CABECERAS, cabecera, PREVIEWS, preview

__all__ = ["numero_svg", "rect_svg", "documento_svg", "texto_svg", "colinas_svg", "poligono_cerrado", "cipres_svg", "TINTA", "PAPEL", "ACENTO", "PALETA_DE", "MIN_ACENTO", "acento_sobre_papel", "tokens", "paisaje", "tira", "libro", "etiqueta", "logo_simbolo_marcalibros", "logo_simbolo_plataforma", "logo_horizontal", "ICONOS", "icono", "sprite", "linea_de_suelo", "caja_punteada", "estado", "CABECERAS", "cabecera", "PREVIEWS", "preview"]
