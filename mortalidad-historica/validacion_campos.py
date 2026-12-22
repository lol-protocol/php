"""Reglas de la validación por campo, comunes a varios CSV: valores permitidos, repetidos, nombres, años, estado y fuente."""
from comun import ESTADOS, RE_ID
from validacion_base import _entero


def _uno_de(nombre, i, error, campo, valor, permitidos, femenino=False):
    """Anota «campo «valor»: debe ser uno/una de …» si `valor` no está en `permitidos`; dice si estaba."""
    if valor in permitidos:
        return True
    error(nombre, i, f"{campo} «{valor}»: debe ser {'una' if femenino else 'uno'} de {permitidos}")
    return False


def _sin_repetir(nombre, i, error, descripcion, vistos, clave):
    """Anota «descripcion repetido (ya está en la fila N)» si `clave` ya salió, y la recuerda en `vistos` (clave → fila)."""
    if clave in vistos:
        error(nombre, i, f"{descripcion} repetido (ya está en la fila {vistos[clave]})")
    vistos.setdefault(clave, i)


def _nombres_es_en(nombre, i, f, error):
    if not f["nombre_spa"].strip() or not f["nombre_eng"].strip():
        error(nombre, i, "faltan los nombres en español o en inglés")


def _estado_y_fuente(nombre, i, f, error):
    if _uno_de(nombre, i, error, "estado", f["estado"], ESTADOS) and f["estado"] == "verificado" and not f["fuente"].strip():
        error(nombre, i, "un dato «verificado» necesita su fuente")


def _anios(nombre, i, f, error, desde_obligatorio=True):
    """Valida desde y hasta (años enteros; hasta puede quedar vacío) y devuelve (desde, hasta)."""
    desde = _entero(f["desde"], -5000, 2100)
    hasta = _entero(f["hasta"], -5000, 2100)
    if desde is None and (desde_obligatorio or f["desde"]):
        error(nombre, i, f"desde «{f['desde']}» no es un año")
    if f["hasta"] and hasta is None:
        error(nombre, i, f"hasta «{f['hasta']}» no es un año")
    if desde is not None and hasta is not None and desde > hasta:
        error(nombre, i, f"desde ({desde}) es posterior a hasta ({hasta})")
    return desde, hasta


def _ids_unicos(nombre, filas, error, clave="id"):
    vistos = {}
    for i, f in enumerate(filas, start=2):
        valor = f[clave]
        if not RE_ID.match(valor):
            error(nombre, i, f"{clave} «{valor}» debe ser minúsculas, dígitos y guion bajo")
        _sin_repetir(nombre, i, error, f"{clave} «{valor}»", vistos, valor)
    return set(vistos)
