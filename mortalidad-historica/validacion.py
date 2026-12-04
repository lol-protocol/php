"""La validación de todos los CSV de datos/: validar() devuelve los errores y las filas leídas."""
from comun import (
    CALIDADES, CAUSAS_DELICADAS, CONFIANZAS, DATOS, ESTADOS, GRUPOS_CAUSA, HERENCIAS, IDIOMAS, INICIOS, POR_IDIOMA, RAIZ,
    RE_FECHA, RESULTADOS_REVISION, cie10_compacto, escritura_coherente, huella,
    RE_CIE10, RE_ID, RE_MONDO, RE_PAIS, REGIONES, SEXOS, leer_csv,
)
from validacion_base import Errores
from validacion_catalogos import validar_causas_historicas, validar_causas_modernas, validar_hereditarias, validar_hitos, validar_paises
from validacion_epidemias import validar_epidemias, validar_modelo, validar_revisiones
from validacion_series import validar_esperanza_vida, validar_inglaterra, validar_londres


def validar():
    """(errores, datos): todos los errores de todos los CSV, y las filas ya leídas de cada uno."""
    error = Errores()
    paises = validar_paises(error)
    causas = validar_causas_modernas(error)
    datos = {
        "paises": [],
        "causas_modernas": [],
        "causas_historicas": validar_causas_historicas(error, causas),
        "epidemias": validar_epidemias(error, causas, paises),
        "hereditarias": validar_hereditarias(error),
        "hitos_registro": validar_hitos(error, paises),
        "londres_muertes": validar_londres(error),
        "inglaterra_tasas": validar_inglaterra(error),
        "modelo_logcuadratico": validar_modelo(error),
        "revisiones": validar_revisiones(error),
        "esperanza_vida": validar_esperanza_vida(error, paises),
    }
    datos["causas_modernas"] = leer_csv(DATOS / "causas_modernas.csv")[1]
    datos["paises"] = leer_csv(DATOS / "paises.csv")[1]
    return error.lista, datos


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
