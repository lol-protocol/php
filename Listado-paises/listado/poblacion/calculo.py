"""El cálculo país por país: nacidos centrales, cada escenario y la banda."""
from listado.poblacion.banda import ESCENARIOS_BANDA
from listado.poblacion.nacimientos import nacimientos

ANIO_MINIMO_SERIE = 2000  # una serie que termina antes se saltea: no se extiende en silencio
COLUMNAS_BANDA = ["codigo", "central_millones", *(f"{nombre}_millones" for nombre, _ in ESCENARIOS_BANDA),
                  "minimo_millones", "maximo_millones"]


def calcular(filas, puntos, natal, ajustes):
    """Escribe en cada fila de paises.csv sus nacidos acumulados (millones) y arma la banda.

    Un país sin serie válida queda vacío: no se arrastra el valor de un cálculo anterior.
    Devuelve (filas de la banda, códigos sin serie, códigos con la serie terminada antes de ANIO_MINIMO_SERIE).
    """
    detalle, sin_datos, incompletas = [], [], []
    for fila in filas:
        codigo = fila["codigo"]
        if codigo not in puntos:
            sin_datos.append(codigo)
            fila["poblacion_historica_acumulada"] = ""
            continue
        if puntos[codigo][-1][0] < ANIO_MINIMO_SERIE:
            incompletas.append(codigo)
            fila["poblacion_historica_acumulada"] = ""
            continue
        nat = natal.get(codigo, {})
        central = nacimientos(puntos[codigo], nat)
        fila["poblacion_historica_acumulada"] = f"{central / 1e6:.2f}"
        variantes = [calculo(puntos[codigo], nat, ajustes.get(codigo), fila["region"]) for _, calculo in ESCENARIOS_BANDA]
        todos = [central, *variantes]
        detalle.append([codigo, *(f"{v / 1e6:.2f}" for v in [*todos, min(todos), max(todos)])])
    return detalle, sin_datos, incompletas
