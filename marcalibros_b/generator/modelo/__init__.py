"""Modelo de datos del lector: diseño del marcalibros y marca guardada en un texto.

El diseño (catálogo o receta de usuario) y la marca (id de texto, rango de caracteres,
etiqueta, id del diseño) son documentos separados; la marca solo referencia al diseño por id.
Los esquemas están en datos/estaticos/esquemas/*.schema.json.

    from modelo import validar_diseno, validar_marca, sugerencias_por_gutenberg"""
from nucleo.rutas import ESQUEMAS
from .validacion import validador_de_esquema, errores_de_esquema, validar_diseno, validar_marca
from .autores import PALABRAS_VACIAS, palabras_del_nombre, mismo_token, anios_de_vida, reconoce_autor, parecido_con_referencias
from .libros import sugerencias_por_gutenberg, cargar_titulos_originales, autor_del_libro, obra_base, obras_del_libro, sugerencias_por_metadatos
from .generos import cargar_generos, genero_de_obra

__all__ = ["ESQUEMAS", "validador_de_esquema", "errores_de_esquema", "validar_diseno", "validar_marca", "PALABRAS_VACIAS", "palabras_del_nombre", "mismo_token", "anios_de_vida", "reconoce_autor", "parecido_con_referencias", "sugerencias_por_gutenberg", "cargar_titulos_originales", "autor_del_libro", "obra_base", "obras_del_libro", "sugerencias_por_metadatos", "cargar_generos", "genero_de_obra"]
