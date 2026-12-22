"""Reglas de la validación por campo, comunes a varios CSV: valores permitidos, repetidos, nombres, años, estado y fuente."""
from comun import ESTADOS, RE_ID
from validacion_base import _entero, _filas, _numero


def _uno_de(aviso, campo, valor, permitidos, femenino=False):
    """Anota «campo «valor»: debe ser uno/una de …» si `valor` no está en `permitidos`; dice si estaba."""
    if valor in permitidos:
        return True
    aviso(f"{campo} «{valor}»: debe ser {'una' if femenino else 'uno'} de {permitidos}")
    return False


def _numero_entre(aviso, mensaje, valor, minimo, maximo, exclusivo=False):
    """El número de `valor` si está entre `minimo` y `maximo` (sin los extremos si `exclusivo`); si no, anota `mensaje` y
    devuelve None. Un texto que no es número, o que es NaN, tampoco sirve."""
    n = _numero(valor)
    if n is not None and n == n and (minimo < n < maximo if exclusivo else minimo <= n <= maximo):
        return n
    aviso(mensaje)
    return None


def _sin_repetir(aviso, i, descripcion, vistos, clave):
    """Anota «descripcion repetido (ya está en la fila N)» si `clave` ya salió, y la recuerda en `vistos` (clave → fila `i`)."""
    if clave in vistos:
        aviso(f"{descripcion} repetido (ya está en la fila {vistos[clave]})")
    vistos.setdefault(clave, i)


def _nombres_es_en(aviso, f):
    if not f["nombre_spa"].strip() or not f["nombre_eng"].strip():
        aviso("faltan los nombres en español o en inglés")


def _estado_y_fuente(aviso, f):
    if _uno_de(aviso, "estado", f["estado"], ESTADOS) and f["estado"] == "verificado" and not f["fuente"].strip():
        aviso("un dato «verificado» necesita su fuente")


def _anios(aviso, f, desde_obligatorio=True):
    """Valida desde y hasta (años enteros; hasta puede quedar vacío) y devuelve (desde, hasta)."""
    desde = _entero(f["desde"], -5000, 2100)
    hasta = _entero(f["hasta"], -5000, 2100)
    if desde is None and (desde_obligatorio or f["desde"]):
        aviso(f"desde «{f['desde']}» no es un año")
    if f["hasta"] and hasta is None:
        aviso(f"hasta «{f['hasta']}» no es un año")
    if desde is not None and hasta is not None and desde > hasta:
        aviso(f"desde ({desde}) es posterior a hasta ({hasta})")
    return desde, hasta


def _ids_unicos(nombre, filas, error, clave="id"):
    vistos = {}
    for i, f, aviso in _filas(nombre, filas, error):
        valor = f[clave]
        if not RE_ID.match(valor):
            aviso(f"{clave} «{valor}» debe ser minúsculas, dígitos y guion bajo")
        _sin_repetir(aviso, i, f"{clave} «{valor}»", vistos, valor)
    return set(vistos)
