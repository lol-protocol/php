"""Los vectores de los catálogos (términos, epidemias, huellas) de datos/vectores.json."""
import consultas
from textos import huella


def causa_moderna(historicas):
    # Cada término como está, en mayúsculas, y unos casos con tildes, ß y vocales árabes.
    entradas = [(fila["termino"], fila["idioma"]) for fila in historicas]
    entradas += [(fila["termino"].upper(), fila["idioma"]) for fila in historicas]
    entradas += [("APOPLEJÍA", "spa"), ("apoplejia", "spa"), ("  Cólera   morbo ", "spa"), ("Schlagfluß", "deu"),
                 ("سُلّ", "ara"), ("mal de ojo", "spa"), ("tisis", "eng"), ("", "spa")]
    return [[termino, idioma, [[r["causa_id"], r["confianza"], r["cie10"]] for r in consultas.causa_moderna(termino, idioma)]]
            for termino, idioma in dict.fromkeys(entradas)]


def epidemias_en():
    anios = [1, 541, 600, 1000, 1348, 1485, 1520, 1600, 1650, 1665, 1700, 1721, 1750, 1793, 1832, 1849, 1870,
             1886, 1889, 1900, 1916, 1918, 1950, 1957, 1968, 2000]
    return [[anio, region, pais, [e["id"] for e in consultas.epidemias_en(anio, region, pais)]]
            for anio in anios
            for region in (None, "Europa", "América", "Asia")
            for pais in (None, "CL", "GB", "IT", "IE")]


def huellas(historicas):
    def con_huella(termino, idioma, causa_id, confianza):
        return [termino, idioma, causa_id, confianza, huella(termino, idioma, causa_id, confianza)]
    return ([con_huella(fila["termino"], fila["idioma"], fila["causa_id"], fila["confianza"]) for fila in historicas[::25]]
            + [con_huella("", "", "", ""), con_huella("Schlagfluß", "deu", "ictus", "alta")])
