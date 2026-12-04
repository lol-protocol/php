"""Reglas comunes de la validación de los CSV de datos/: columnas, el acumulador de errores y los lectores de campos."""
from comun import (
    CALIDADES, CAUSAS_DELICADAS, CONFIANZAS, DATOS, ESTADOS, GRUPOS_CAUSA, HERENCIAS, IDIOMAS, INICIOS, POR_IDIOMA, RAIZ,
    RE_FECHA, RESULTADOS_REVISION, cie10_compacto, escritura_coherente, huella,
    RE_CIE10, RE_ID, RE_MONDO, RE_PAIS, REGIONES, SEXOS, leer_csv,
)


COLUMNAS = {
    "paises": ["codigo", "nombre", "region"],
    "causas_modernas": ["id", "nombre_spa", "nombre_eng", "cie10", "grupo"],
    "causas_historicas": ["termino", "idioma", "causa_id", "confianza", "desde", "hasta", "nota", "estado", "fuente"],
    "epidemias": ["id", "nombre", "agente", "causa_id", "desde", "hasta", "regiones", "paises", "mortalidad",
                  "muertes_min", "muertes_max", "confianza", "nota", "estado", "fuente"],
    "revisiones": ["idioma", "termino", "causa_id", "huella", "resultado", "revisor", "fecha", "nota"],
    "hereditarias": ["id", "nombre_spa", "nombre_eng", "herencia", "omim", "mondo", "frecuencia_mayor_en",
                     "inicio_tipico", "nota", "estado", "fuente"],
    "hitos_registro": ["codigo", "tipo", "desde", "nota", "estado", "fuente"],
    "modelo_logcuadratico": ["sexo", "edad", "ax", "bx", "cx", "vx"],
    "londres_muertes": ["anio", "muertes_totales", "muertes_viruela", "estado", "fuente"],
    "inglaterra_tasas": ["anio", "natalidad", "mortalidad", "estado", "fuente"],
    "esperanza_vida": ["codigo", "desde", "hasta", "sexo", "edad", "esperanza_restante",
                       "supervivencia_hasta_edad", "incertidumbre_baja", "incertidumbre_alta", "calidad",
                       "estado", "fuente"],
}


class Errores:
    """Junta los errores con la fila en que ocurren, para decirlos todos de una vez."""

    def __init__(self):
        self.lista = []

    def __call__(self, archivo, fila, mensaje):
        donde = archivo if fila is None else f"{archivo}.csv fila {fila}"
        self.lista.append(f"{donde}: {mensaje}")


def _entero(valor, minimo=None, maximo=None):
    """int del texto, o None si no es un entero (o sale del rango)."""
    try:
        n = int(valor)
    except (TypeError, ValueError):
        return None
    if (minimo is not None and n < minimo) or (maximo is not None and n > maximo):
        return None
    return n


def _numero(valor):
    try:
        return float(valor)
    except (TypeError, ValueError):
        return None


def _leer(nombre, error):
    """Filas del CSV, o None si faltan columnas o sobran (el error ya quedó anotado)."""
    columnas, filas = leer_csv(DATOS / f"{nombre}.csv")
    if columnas != COLUMNAS[nombre]:
        error(nombre, None, f"las columnas deberían ser {COLUMNAS[nombre]} y son {columnas}")
        return None
    return filas


def _estado_y_fuente(nombre, i, f, error):
    if f["estado"] not in ESTADOS:
        error(nombre, i, f"estado «{f['estado']}»: debe ser uno de {ESTADOS}")
    elif f["estado"] == "verificado" and not f["fuente"].strip():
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
        if valor in vistos:
            error(nombre, i, f"{clave} «{valor}» repetido (ya está en la fila {vistos[valor]})")
        vistos.setdefault(valor, i)
    return set(vistos)


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
