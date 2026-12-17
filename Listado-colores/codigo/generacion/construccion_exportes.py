"""Los exportes de máquina y las entradas del manifiesto que arma construccion.py."""
import exportes


def exportes_de_maquina(datos):
    """Los exportes de máquina (colores.jsonl, gazetteer, patrones de spaCy y léxico UD), ya calculados."""
    filas_gazetteer = exportes.filas_gazetteer(datos)  # ordenarlas cuesta: una vez para el TSV, los patrones y el informe
    return {"filas_gazetteer": filas_gazetteer, "jsonl": exportes.colores_jsonl(datos),
            "tsv": exportes.gazetteer_tsv(datos, filas_gazetteer), "patrones": exportes.spacy_patrones(datos, filas_gazetteer),
            "lexico_ud": exportes.lexico_ud(datos)}


def entradas_del_manifiesto(rutas, leidos, completa_texto, maquina):
    """Las entradas del manifiesto (datos y exportes), en el orden del README. nombres-completos.csv va con el texto que genera este programa."""
    base = rutas["CARPETA"]
    fuentes = (("ANOTADA", "anotada"), ("SIGNIFICADOS", "traducidos"), ("LEXICO", "lexico"), ("EVIDENCIA", "evidencia"),
               ("CULTURALES", "culturales"), ("CATEGORIAS", "gramaticales"), ("REFERENCIAS", "referencias"))
    entradas = [(rutas[ruta].relative_to(base).as_posix(), len(leidos[clave]), rutas[ruta].read_text(encoding="utf-8"), None) for ruta, clave in fuentes]
    entradas.append((rutas["COMPLETA"].relative_to(base).as_posix(), len(leidos["completa"]), completa_texto, None))
    jsonl, tsv, lexico_ud = maquina["jsonl"], maquina["tsv"], maquina["lexico_ud"]
    exportados = [("exportes/colores.jsonl", jsonl.count("\n"), jsonl, None),
                  ("exportes/gazetteer.tsv", tsv.count("\n") - 1, tsv, exportes.COLUMNAS_GAZETTEER)]
    exportados += [(f"exportes/spacy/{codigo}.jsonl", texto.count("\n"), texto, None) for codigo, texto in maquina["patrones"].items()]
    exportados.append(("exportes/lexico-ud.tsv", lexico_ud.count("\n") - 1, lexico_ud, exportes.COLUMNAS_LEXICO_UD))
    return entradas, exportados
