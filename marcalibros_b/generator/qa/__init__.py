"""Validaciones automáticas, detección de duplicados y hojas de contacto."""
from .archivos import MAX_SVG_BYTES, MAX_JPG_BYTES, MAX_JPG_ALTA_BYTES, NS_SVG, XMLNS, validar_svg, validar_jpg
from .datos import ESTADOS_GUTENBERG, validar_taxonomia, MUERTE_MAXIMA, validar_frases
from .legibilidad import ESCALA_MINIATURA, MIN_PIXELES_MOTIVO, UMBRAL_CAMBIO, TONOS_TEXTO, MIN_CONTRASTE_TEXTO, OPACIDADES_VELO, pixeles_de_motivo, color_contrario, contraste_texto, mejor_texto
from .duplicados import UMBRAL_DUPLICADO, estirar_huella, huella_visual, parecido_a, revisar_duplicados
from .hojas import hoja_de_miniaturas, hoja_de_contacto

__all__ = ["MAX_SVG_BYTES", "MAX_JPG_BYTES", "MAX_JPG_ALTA_BYTES", "NS_SVG", "XMLNS", "validar_svg", "validar_jpg", "ESTADOS_GUTENBERG", "validar_taxonomia", "MUERTE_MAXIMA", "validar_frases", "ESCALA_MINIATURA", "MIN_PIXELES_MOTIVO", "UMBRAL_CAMBIO", "TONOS_TEXTO", "MIN_CONTRASTE_TEXTO", "OPACIDADES_VELO", "pixeles_de_motivo", "color_contrario", "contraste_texto", "mejor_texto", "UMBRAL_DUPLICADO", "estirar_huella", "huella_visual", "parecido_a", "revisar_duplicados", "hoja_de_miniaturas", "hoja_de_contacto"]
