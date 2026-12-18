"""datos/vectores.json: los casos que prueban los ports a PHP y a JS contra consultas.py."""
import consultas
from textos import huella

SEXOS_DE_PRUEBA = ("T", "F", "M")


def _causa_moderna(historicas):
    # Cada término como está, en mayúsculas, y unos casos con tildes, ß y vocales árabes.
    entradas = [(f["termino"], f["idioma"]) for f in historicas]
    entradas += [(f["termino"].upper(), f["idioma"]) for f in historicas]
    entradas += [("APOPLEJÍA", "spa"), ("apoplejia", "spa"), ("  Cólera   morbo ", "spa"), ("Schlagfluß", "deu"),
                 ("سُلّ", "ara"), ("mal de ojo", "spa"), ("tisis", "eng"), ("", "spa")]
    return [[termino, idioma, [[r["causa_id"], r["confianza"], r["cie10"]] for r in consultas.causa_moderna(termino, idioma)]]
            for termino, idioma in dict.fromkeys(entradas)]


def _epidemias_en():
    anios = [1, 541, 600, 1000, 1348, 1485, 1520, 1600, 1650, 1665, 1700, 1721, 1750, 1793, 1832, 1849, 1870,
             1886, 1889, 1900, 1916, 1918, 1950, 1957, 1968, 2000]
    return [[anio, region, pais, [e["id"] for e in consultas.epidemias_en(anio, region, pais)]]
            for anio in anios
            for region in (None, "Europa", "América", "Asia")
            for pais in (None, "CL", "GB", "IT", "IE")]


def _esperanza():
    return [[codigo, anio, edad, sexo, consultas.esperanza_restante(codigo, anio, edad, sexo),
             consultas.supervivencia(codigo, anio, edad, sexo), _lista_o_nulo(consultas.banda_esperanza(codigo, anio, edad, sexo))]
            for codigo in ("CL", "SE", "ES", "GB", "JP", "NG", "AD", "XK", "FI", "R:Europa", "R:África", "ZZ")
            for anio in (1545, 1760, 1775, 1799, 1800, 1855, 1900, 1949, 1950, 1985, 2009, 2010)
            for edad in (0, 5, 15)
            for sexo in SEXOS_DE_PRUEBA]


def _lista_o_nulo(valor):
    return None if valor is None else list(valor)


def _londres():
    londres = []
    for anio in range(1620, 1911):
        m = consultas.muertes_londres(anio)
        londres.append([anio, None if m is None else m["totales"], None if m is None else m["viruela"],
                        consultas.exceso_de_muertes_londres(anio)])
    return londres


def _inglaterra(datos):
    def punto(anio):
        return [anio, consultas.tasas_inglaterra(anio), consultas.exceso_de_mortalidad_inglaterra(anio)]
    return {
        "puntos": [punto(int(f["anio"])) for f in datos["inglaterra_tasas"]] + [punto(1542)],
        "anormales": consultas.anios_de_mortalidad_anormal_inglaterra(),
        "anormales_1_3": consultas.anios_de_mortalidad_anormal_inglaterra(1.3),
    }


def _huellas(historicas):
    def con_huella(termino, idioma, causa_id, confianza):
        return [termino, idioma, causa_id, confianza, huella(termino, idioma, causa_id, confianza)]
    return ([con_huella(f["termino"], f["idioma"], f["causa_id"], f["confianza"]) for f in historicas[::25]]
            + [con_huella("", "", "", ""), con_huella("Schlagfluß", "deu", "ictus", "alta")])


def _plausibilidad():
    plausibilidad = []
    for codigo in ("SE", "CL", "ES", "NG", "JP", "GB", "R:Europa", "ZZ"):
        for anio in (1545, 1775, 1805, 1895, 1955, 1995):
            for sexo in SEXOS_DE_PRUEBA:
                def comunes(desde):
                    return consultas.edades_de_muerte_comunes(codigo, anio, desde, sexo)
                plausibilidad.append([codigo, anio, sexo, {
                    "llegar": [[e, consultas.probabilidad_de_llegar_a(codigo, anio, e, sexo)] for e in (0, 1, 5, 15, 40, 70, 110)],
                    "esperados": [[6, e, consultas.supervivientes_esperados(codigo, anio, 6, e, sexo)] for e in (5, 15)],
                    "fraccion": [[d, e, consultas.fraccion_de_muertes_antes_de(codigo, anio, e, d, sexo)]
                                 for d, e in ((0, 5), (0, 15), (15, 40), (15, 60))],
                    "percentiles": [[d, q, consultas.edad_de_muerte_percentil(codigo, anio, q, d, sexo)]
                                    for d, q in ((0, 0.1), (0, 0.5), (0, 0.9), (15, 0.5))],
                    "comunes": [[0, comunes(0)], [15, comunes(15)]],
                }])
    return plausibilidad


def vectores(datos):
    """datos/vectores.json: las respuestas de consultas.py a un conjunto fijo de entradas.

    Los ports (php/ y js/) tienen que dar exactamente lo mismo; sus pruebas lo comprueban. Si cambias una
    consulta de consultas.py, regenera con `python3 generar_tabla.py` y sigue el cambio en los dos ports.
    """
    historicas = datos["causas_historicas"]
    paises = sorted(p["codigo"] for p in datos["paises"])
    return {
        "huellas": _huellas(historicas),
        "plausibilidad": _plausibilidad(),
        "causa_moderna": _causa_moderna(historicas),
        "epidemias_en": _epidemias_en(),
        "region_de": [[c, consultas.region_de(c)] for c in paises + ["ZZ", "gb", ""]],
        "hitos_de": [[c, [[h["tipo"], int(h["desde"])] for h in consultas.hitos_de(c)]] for c in ("CL", "FR", "GB", "ES", "ZZ")],
        "esperanza": _esperanza(),
        "londres": _londres(),
        "inglaterra": _inglaterra(datos),
    }
