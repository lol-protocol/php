"""Validación de las fuentes: referencias.csv, evidencia.csv y significados-culturales.csv."""
from avisos import Avisos
from constantes import (
    AMBITOS, BASE_MISTICO, BASE_PSICOLOGICO, COLORES_CON_ESTUDIOS, RE_ID_REFERENCIA, SOLIDEZ, TIPOS_REFERENCIA,
    VERIFICACION,
)
from md import exportables, texto_valido


def ids_de(campo):
    return [i for i in campo.split(";") if i]


def marcar_referencias(lista, ids, usadas, av, n):
    """Marca cada id de `lista` como usada y reporta en `av` los que no estén en `ids`."""
    for i in lista:
        usadas.add(i)
        if i not in ids:
            av.linea(n, f"referencia desconocida {i!r}")


def validar_referencias(filas, errores):
    """Reglas de referencias.csv: ids únicos y con forma válida, tipo y verificación conocidos, cita sin barras, URL https y orden."""
    av = Avisos("referencias.csv", errores)
    ids = []
    for n, fila in enumerate(filas, start=2):
        i = fila["id"]
        if not RE_ID_REFERENCIA.fullmatch(i):
            av.linea(n, f"id no válido {i!r}")
        if i in ids:
            av.linea(n, f"id repetido {i!r}")
        ids.append(i)
        if fila["tipo"] not in TIPOS_REFERENCIA or fila["verificacion"] not in VERIFICACION:
            av.linea(n, f"tipo o verificacion no válidos ({fila['tipo']}, {fila['verificacion']})")
        if not texto_valido(fila["cita"]):
            av.linea(n, "cita vacía o con '|' o saltos de línea")
        if fila["url"] and not fila["url"].startswith("https://"):
            av.linea(n, "la url debe empezar por https://")
        if fila["tipo"] == "web" and not fila["url"]:
            av.linea(n, "una página web necesita url")
    av.orden(ids, "id")
    return set(ids)


def validar_evidencia(filas, anotada, ids, errores, usadas):
    """Reglas de evidencia.csv: una fila por color en su orden, bases válidas y referencias que existen (`ids`); agrega a `usadas` las que cita."""
    av = Avisos("evidencia.csv", errores)
    if [f["nombre_ingles"] for f in filas] != [f["nombre_ingles"] for f in anotada]:
        av.general("debe tener una fila por color de colores.csv, en el mismo orden")
        return
    con_estudios = set()
    for n, fila in enumerate(filas, start=2):
        nombre = fila["nombre_ingles"]
        if fila["base_psicologico"] not in BASE_PSICOLOGICO or fila["base_mistico"] not in BASE_MISTICO:
            av.linea(n, f"base no válida ({fila['base_psicologico']}, {fila['base_mistico']})")
        if fila["base_psicologico"] == "hay_estudios":
            con_estudios.add(nombre)
        for campo in ("referencias_psicologico", "referencias_mistico"):
            lista = ids_de(fila[campo])
            if lista != sorted(set(lista)):
                av.linea(n, f"{campo} debe ir ordenado y sin repetidos")
            marcar_referencias(lista, ids, usadas, av, n)
        if fila["base_psicologico"] == "hay_estudios" and "jonauskaite2020" not in ids_de(fila["referencias_psicologico"]):
            av.linea(n, f"{nombre} tiene estudios pero no cita jonauskaite2020")
        if fila["base_psicologico"] == "derivado" and fila["referencias_psicologico"]:
            av.linea(n, "un significado derivado no lleva referencias psicológicas")
        if fila["base_mistico"] == "tradicion_moderna" and "leland2016" not in ids_de(fila["referencias_mistico"]):
            av.linea(n, f"{nombre} es tradición moderna pero no cita leland2016")
        if fila["base_mistico"] == "derivado" and fila["referencias_mistico"]:
            av.linea(n, "un significado derivado no lleva referencias místicas")
    if con_estudios != COLORES_CON_ESTUDIOS:
        av.general(f"los colores con estudios deben ser exactamente {sorted(COLORES_CON_ESTUDIOS)}")


def validar_culturales(filas, anotada, ids, errores, usadas):
    """Reglas de significados-culturales.csv: color, ámbito y solidez válidos, matiz sin barras y referencias que existen (`ids`); agrega a `usadas` las que cita."""
    av = Avisos("significados-culturales.csv", errores)
    orden = {f["nombre_ingles"]: n for n, f in enumerate(anotada)}
    claves = []
    for n, fila in enumerate(filas, start=2):
        if fila["color"] not in orden or fila["ambito"] not in AMBITOS or fila["solidez"] not in SOLIDEZ:
            av.linea(n, f"color, ámbito o solidez no válidos ({fila['color']}, {fila['ambito']}, {fila['solidez']})")
            continue
        claves.append((orden[fila["color"]], fila["ambito"]))
        if not texto_valido(fila["matiz"]):
            av.linea(n, "matiz vacío o con '|' o saltos de línea")
        lista = ids_de(fila["referencias"])
        if not lista:
            av.linea(n, "cada matiz necesita al menos una referencia")
        marcar_referencias(lista, ids, usadas, av, n)
    av.orden(claves, "color (orden de colores.csv) y ámbito")


__all__ = exportables(globals(), __name__)  # lo definido aquí, no lo importado
