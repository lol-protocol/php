"""La línea de marca (logos, iconos, estados vacíos, cabeceras y previews) y sus tokens de color."""
from .svg import _n, _svg, texto_svg, _colinas, _poli, _cipres
from .colores import TINTA, PAPEL, ACENTO, PALETA_DE, MIN_ACENTO, acento_sobre_papel, tokens
from .logos import paisaje, tira, libro, etiqueta, logo_simbolo_marcalibros, logo_simbolo_plataforma, logo_horizontal
from .iconos import ICONOS, icono, sprite
from .pantallas import _suelo, _punteada, estado, CABECERAS, cabecera, PREVIEWS, preview

__all__ = ["_n", "_svg", "texto_svg", "_colinas", "_poli", "_cipres", "TINTA", "PAPEL", "ACENTO", "PALETA_DE", "MIN_ACENTO", "acento_sobre_papel", "tokens", "paisaje", "tira", "libro", "etiqueta", "logo_simbolo_marcalibros", "logo_simbolo_plataforma", "logo_horizontal", "ICONOS", "icono", "sprite", "_suelo", "_punteada", "estado", "CABECERAS", "cabecera", "PREVIEWS", "preview"]
