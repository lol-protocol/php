"""Validación de las fuentes: referencias.csv, evidencia.csv y significados-culturales.csv."""
from constantes import (
    AMBITOS, BASE_MISTICO, BASE_PSICOLOGICO, COLORES_CON_ESTUDIOS, RE_ID_REFERENCIA, SOLIDEZ, TIPOS_REFERENCIA,
    VERIFICACION,
)
from md import texto_valido


def ids_de(campo):
    return [i for i in campo.split(";") if i]


def marcar_referencias(lista, ids, usadas, errores, archivo, n):
    """Marca cada id de `lista` como usada y reporta en `errores` los que no estén en `ids`."""
    for i in lista:
        usadas.add(i)
        if i not in ids:
            errores.append(f"{archivo} línea {n}: referencia desconocida {i!r}")


def validar_referencias(filas, errores):
    ids = []
    for n, fila in enumerate(filas, start=2):
        i = fila["id"]
        if not RE_ID_REFERENCIA.fullmatch(i):
            errores.append(f"referencias.csv línea {n}: id no válido {i!r}")
        if i in ids:
            errores.append(f"referencias.csv línea {n}: id repetido {i!r}")
        ids.append(i)
        if fila["tipo"] not in TIPOS_REFERENCIA or fila["verificacion"] not in VERIFICACION:
            errores.append(f"referencias.csv línea {n}: tipo o verificacion no válidos ({fila['tipo']}, {fila['verificacion']})")
        if not texto_valido(fila["cita"]):
            errores.append(f"referencias.csv línea {n}: cita vacía o con '|' o saltos de línea")
        if fila["url"] and not fila["url"].startswith("https://"):
            errores.append(f"referencias.csv línea {n}: la url debe empezar por https://")
        if fila["tipo"] == "web" and not fila["url"]:
            errores.append(f"referencias.csv línea {n}: una página web necesita url")
    if ids != sorted(ids):
        errores.append("referencias.csv: las filas deben ir ordenadas por id")
    return set(ids)


def validar_evidencia(filas, anotada, ids, errores, usadas):
    if [f["nombre_ingles"] for f in filas] != [f["nombre_ingles"] for f in anotada]:
        errores.append("evidencia.csv: debe tener una fila por color de colores.csv, en el mismo orden")
        return
    con_estudios = set()
    for n, fila in enumerate(filas, start=2):
        nombre = fila["nombre_ingles"]
        if fila["base_psicologico"] not in BASE_PSICOLOGICO or fila["base_mistico"] not in BASE_MISTICO:
            errores.append(f"evidencia.csv línea {n}: base no válida ({fila['base_psicologico']}, {fila['base_mistico']})")
        if fila["base_psicologico"] == "hay_estudios":
            con_estudios.add(nombre)
        for campo in ("referencias_psicologico", "referencias_mistico"):
            lista = ids_de(fila[campo])
            if lista != sorted(set(lista)):
                errores.append(f"evidencia.csv línea {n}: {campo} debe ir ordenado y sin repetidos")
            marcar_referencias(lista, ids, usadas, errores, "evidencia.csv", n)
        if fila["base_psicologico"] == "hay_estudios" and "jonauskaite2020" not in ids_de(fila["referencias_psicologico"]):
            errores.append(f"evidencia.csv línea {n}: {nombre} tiene estudios pero no cita jonauskaite2020")
        if fila["base_psicologico"] == "derivado" and fila["referencias_psicologico"]:
            errores.append(f"evidencia.csv línea {n}: un significado derivado no lleva referencias psicológicas")
        if fila["base_mistico"] == "tradicion_moderna" and "leland2016" not in ids_de(fila["referencias_mistico"]):
            errores.append(f"evidencia.csv línea {n}: {nombre} es tradición moderna pero no cita leland2016")
        if fila["base_mistico"] == "derivado" and fila["referencias_mistico"]:
            errores.append(f"evidencia.csv línea {n}: un significado derivado no lleva referencias místicas")
    if con_estudios != COLORES_CON_ESTUDIOS:
        errores.append(f"evidencia.csv: los colores con estudios deben ser exactamente {sorted(COLORES_CON_ESTUDIOS)}")


def validar_culturales(filas, anotada, ids, errores, usadas):
    orden = {f["nombre_ingles"]: n for n, f in enumerate(anotada)}
    claves = []
    for n, fila in enumerate(filas, start=2):
        if fila["color"] not in orden or fila["ambito"] not in AMBITOS or fila["solidez"] not in SOLIDEZ:
            errores.append(f"significados-culturales.csv línea {n}: color, ámbito o solidez no válidos ({fila['color']}, {fila['ambito']}, {fila['solidez']})")
            continue
        claves.append((orden[fila["color"]], fila["ambito"]))
        if not texto_valido(fila["matiz"]):
            errores.append(f"significados-culturales.csv línea {n}: matiz vacío o con '|' o saltos de línea")
        lista = ids_de(fila["referencias"])
        if not lista:
            errores.append(f"significados-culturales.csv línea {n}: cada matiz necesita al menos una referencia")
        marcar_referencias(lista, ids, usadas, errores, "significados-culturales.csv", n)
    if claves != sorted(claves):
        errores.append("significados-culturales.csv: las filas deben ir ordenadas por color (orden de colores.csv) y ámbito")


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
