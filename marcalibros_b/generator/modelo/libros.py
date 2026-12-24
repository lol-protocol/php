"""Sugerir qué piezas del catálogo corresponden a un libro (por Gutenberg o por sus metadatos)."""
from functools import lru_cache

from nucleo.piezas import id_de_pieza, recorrer_autores
from nucleo.rutas import CATALOGO, cargar_yaml

from .autores import palabras_del_nombre, parecido_con_referencias, reconoce_autor


def sugerencias_por_gutenberg(manifiesto):
    """Id de Gutenberg → ids de diseño de catálogo sugeribles al abrir ese texto.
    Solo cuenta lo `verificado`: un id sin comprobar no debe mover al lector."""
    out = {}
    for e in manifiesto["entradas"]:
        if e["gutenberg_estado"] == "verificado" and e["gutenberg_id"]:
            out.setdefault(str(e["gutenberg_id"]), []).append(f"cat:{e['id']}")
    return out


@lru_cache(maxsize=1)
def cargar_titulos_originales():
    """{id de autor: {id de obra: [títulos en el idioma original]}} (datos/estaticos/catalogo/titulos-originales.yaml, opcional)."""
    ruta = CATALOGO / "titulos-originales.yaml"
    if not ruta.exists():
        return {}
    return (cargar_yaml(ruta) or {}).get("autores", {})


def autor_del_libro(libro, autor):
    """¿Alguno de los autores del libro (metadatos de Gutendex) es este autor del catálogo?"""
    return any(reconoce_autor(autor["nombre"], autor.get("epoca"), a.get("name", ""), a.get("birth_year"), a.get("death_year"))
               for a in libro.get("authors", []))


def obra_base(autor, de):
    """Índice (desde 0) de la obra de un autor de la que sale un tema «de»: la de título igual y, si no, la única obra
    sin `de` cuyo título contiene todas las palabras de `de` («Frankenstein» → «Frankenstein o el moderno Prometeo»).
    None si no hay una sola."""
    obras = autor.get("obras", [])
    exactas = [i for i, o in enumerate(obras) if o["titulo"] == de and not o.get("de")]
    if exactas:
        return exactas[0]
    palabras = set(palabras_del_nombre(de))
    contienen = [i for i, o in enumerate(obras) if not o.get("de") and palabras and palabras <= set(palabras_del_nombre(o["titulo"]))]
    return contienen[0] if len(contienen) == 1 else None


def obras_del_libro(libro, autor, titulos_originales=None):
    """Para cada obra del autor (en orden de variante), True si el título del libro se parece a su título en
    español, al original (datos/estaticos/catalogo/titulos-originales.yaml) o, en un tema «de» otra obra, al de esa obra."""
    originales = cargar_titulos_originales() if titulos_originales is None else titulos_originales
    titulo = palabras_del_nombre(libro.get("title", ""))
    propios = originales.get(autor["id"], {})
    salida = []
    for obra in autor.get("obras", []):
        refs = [obra["titulo"], *propios.get(obra["id"], [])]
        if obra.get("de"):  # tema sacado de otra obra: también cuenta el título de esa obra y sus títulos originales
            base = obra_base(autor, obra["de"])
            refs += [obra["de"]] + (propios.get(autor["obras"][base]["id"], []) if base is not None else [])
        salida.append(parecido_con_referencias(refs, titulo))
    return salida


def sugerencias_por_metadatos(libro, config, titulos_originales=None):
    """Piezas del catálogo sugeribles para un libro de Gutenberg, a partir de sus metadatos
    (`{"title": ..., "authors": [{"name": "Bécquer, Gustavo Adolfo", "birth_year": 1836, "death_year": 1870}]}`,
    como lo da Gutendex). Devuelve [{"diseno": "cat:<pieza>", "nivel": "obra"|"autor"}]: primero las piezas
    cuya obra o tema se parece al título del libro (en español o en el idioma original, si está en
    datos/estaticos/catalogo/titulos-originales.yaml), luego las demás del mismo autor, en orden de variante."""
    salida = []
    for mov, autor in recorrer_autores(config):
        if autor_del_libro(libro, autor):
            propias = [{"diseno": f"cat:{id_de_pieza(mov['id'], autor['id'], v)}", "nivel": "obra" if coincide else "autor"}
                       for v, coincide in enumerate(obras_del_libro(libro, autor, titulos_originales), 1)]
            salida += sorted(propias, key=lambda x: x["nivel"] != "obra")
    return salida
