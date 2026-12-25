"""El informe informes/sugerencias_indices.md."""
from listado.sugerencias.desvios import DESVIO_MINIMO, ajuste_del_modelo
from listado.sugerencias.modelos import FALTANTES_MAXIMOS, MODELOS
from listado.tablas.formato import celda, lineas_de_tabla


def _dato(valor, decimales):
    return "—" if valor is None else f"{valor:.{decimales}f}"


def _modelo(nombre, coef, variables):
    """«IG ≈ 0.50 + 1.20 × IDH − …»."""
    terminos = (f"{'+' if c >= 0 else '−'} {abs(c):.2f} × {variable}" for c, (variable, _) in zip(coef[1:], variables))
    return f"{nombre} ≈ {coef[0]:.2f} {' '.join(terminos)}"


def _fila(d, sugerido, clave):
    return [d["n"], str(d[clave]), f"{sugerido:.1f}", _dato(d["emi"], 1), _dato(d["idh"], 3), _dato(d["net"], 0),
            _dato(d["alf"], 0), celda(d["fh"]), _dato(d["cpi"], 0), _dato(d["eiu"], 1),
            d["cg"] if clave in ("ig", "io") else d["cp"]]


def seccion(registros, nombre, clave, variables):
    """Las líneas de un índice, debajo de su título: el modelo y los países que se apartan."""
    ajuste = ajuste_del_modelo(registros, clave, variables)
    if not ajuste:
        return ["No hay países con datos suficientes para ajustar el modelo."]
    usados, coef, r2, marcados = ajuste
    lineas = [f"{len(usados)} países ({len(registros) - len(usados)} sin datos suficientes). "
              f"R² = {r2:.2f}. Modelo: {_modelo(nombre, coef, variables)}.", ""]
    if not marcados:
        return [*lineas, "Ningún país se aparta tanto."]
    encabezados = ["País", f"{nombre} actual", "Sugerido", "Emigrantes (%)", "IDH", "Internet (%)",
                   "Alfabetización (%)", "Libertad", "CPI", "Democracia (EIU)", "Comentario"]
    return lineas + lineas_de_tabla(encabezados, [_fila(d, sugerido, clave) for d, sugerido in marcados])


def sugerencias_md(registros):
    """El informe sugerencias_indices.md."""
    partes = ["# Sugerencias de índices desde los datos", "",
              "> Generado por `generar_tabla.py` (`listado/sugerencias/`). No editar a mano. Para cada índice, "
              "una regresión lineal sobre los datos con los puntajes actuales como objetivo. Se listan "
              f"los países cuyo puntaje se aparta {str(DESVIO_MINIMO).replace('.', ',')} puntos o más de lo "
              "que predicen sus datos: no son errores, son los casos que conviene revisar. Un dato "
              "faltante cuenta como la media de los demás países; los países a los que les falta más "
              f"de {FALTANTES_MAXIMOS} dato del modelo quedan fuera.", ""]
    for nombre, clave, variables in MODELOS:
        partes += [f"## {nombre}", "", *seccion(registros, nombre, clave, variables), ""]
    return "\n".join(partes)
