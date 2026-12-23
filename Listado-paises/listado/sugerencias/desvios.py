"""Los países cuyo puntaje se aparta de lo que predicen sus datos."""
from listado.sugerencias.modelos import MODELOS, alcanzan, con_datos
from listado.sugerencias.regresion import ajustar
from listado.tablas.formato import clave_nombre

DESVIO_MINIMO = 1.5


def desvios(registros, clave, prediccion, minimo=DESVIO_MINIMO):
    """Registros cuyo puntaje se aparta de la predicción (acotada a 1–5) en al menos minimo,
    de mayor a menor desvío."""
    marcados = []
    for d in registros:
        sugerido = min(5.0, max(1.0, prediccion[d["c"]]))
        if abs(d[clave] - sugerido) >= minimo:
            marcados.append((d, sugerido))
    return sorted(marcados, key=lambda par: (-abs(par[0][clave] - par[1]), clave_nombre(par[0]["n"])))


def desvios_por_pais(registros):
    """codigo -> {clave del índice: sugerido, redondeado a un decimal} de los países marcados.
    Lo usa la vista para señalarlos."""
    marcas = {}
    for _, clave, variables in MODELOS:
        usados = con_datos(registros, variables)
        if not alcanzan(usados, variables):
            continue
        _, _, pred, _ = ajustar(usados, clave, variables)
        for d, sugerido in desvios(usados, clave, pred):
            marcas.setdefault(d["c"], {})[clave] = round(sugerido, 1)
    return marcas

