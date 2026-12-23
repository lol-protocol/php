"""Reglas de la validación por campo, comunes a varios CSV: valores permitidos, repetidos, nombres, años, estado y fuente."""
from comun import ESTADOS, RE_ID
from validacion_base import como_entero, recorrer_filas, como_numero


def uno_de(aviso, campo, valor, permitidos, femenino=False):
    """Anota «campo «valor»: debe ser uno/una de …» si `valor` no está en `permitidos`; dice si estaba."""
    if valor in permitidos:
        return True
    aviso(f"{campo} «{valor}»: debe ser {'una' if femenino else 'uno'} de {permitidos}")
    return False


def numero_entre(aviso, mensaje, valor, minimo, maximo, exclusivo=False):
    """El número de `valor` si está entre `minimo` y `maximo` (sin los extremos si `exclusivo`); si no, anota `mensaje` y
    devuelve None. Un texto que no es número, o que es NaN, tampoco sirve."""
    n = como_numero(valor)
    if n is not None and n == n and (minimo < n < maximo if exclusivo else minimo <= n <= maximo):
        return n
    aviso(mensaje)
    return None


def sin_repetir(aviso, i, descripcion, vistos, clave):
    """Anota «descripcion repetido (ya está en la fila N)» si `clave` ya salió, y la recuerda en `vistos` (clave → fila `i`)."""
    if clave in vistos:
        aviso(f"{descripcion} repetido (ya está en la fila {vistos[clave]})")
    vistos.setdefault(clave, i)


def nombres_es_en(aviso, fila):
    if not fila["nombre_spa"].strip() or not fila["nombre_eng"].strip():
        aviso("faltan los nombres en español o en inglés")


def estado_y_fuente(aviso, fila):
    if uno_de(aviso, "estado", fila["estado"], ESTADOS) and fila["estado"] == "verificado" and not fila["fuente"].strip():
        aviso("un dato «verificado» necesita su fuente")


def anio_valido(aviso, fila, campo, minimo, maximo):
    """El año entero de `fila[campo]` entre `minimo` y `maximo`; si no lo es, lo anota y devuelve None."""
    anio = como_entero(fila[campo], minimo, maximo)
    if anio is None:
        aviso(f"{campo} «{fila[campo]}» no es un año")
    return anio


def anios_de_fila(aviso, fila, desde_obligatorio=True):
    """Valida desde y hasta (años enteros; hasta puede quedar vacío) y devuelve (desde, hasta)."""
    desde = como_entero(fila["desde"], -5000, 2100)
    hasta = como_entero(fila["hasta"], -5000, 2100)
    if desde is None and (desde_obligatorio or fila["desde"]):
        aviso(f"desde «{fila['desde']}» no es un año")
    if fila["hasta"] and hasta is None:
        aviso(f"hasta «{fila['hasta']}» no es un año")
    if desde is not None and hasta is not None and desde > hasta:
        aviso(f"desde ({desde}) es posterior a hasta ({hasta})")
    return desde, hasta


def ids_unicos(nombre, filas, error, clave="id"):
    vistos = {}
    for i, fila, aviso in recorrer_filas(nombre, filas, error):
        valor = fila[clave]
        if not RE_ID.match(valor):
            aviso(f"{clave} «{valor}» debe ser minúsculas, dígitos y guion bajo")
        sin_repetir(aviso, i, f"{clave} «{valor}»", vistos, valor)
    return set(vistos)
