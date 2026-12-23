"""El informe informes/sugerencias_indices.md."""
from listado.sugerencias.desvios import DESVIO_MINIMO, desvios
from listado.sugerencias.modelos import FALTANTES_MAXIMOS, MODELOS, alcanzan, con_datos
from listado.sugerencias.regresion import ajustar
from listado.tablas.formato import celda_md


def _dato(valor, decimales):
    return "—" if valor is None else f"{valor:.{decimales}f}"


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
        usados = con_datos(registros, variables)
        if not alcanzan(usados, variables):
            partes += [f"## {nombre}", "", "No hay países con datos suficientes para ajustar el modelo.", ""]
            continue
        coef, r2, pred, _ = ajustar(usados, clave, variables)
        marcados = desvios(usados, clave, pred)
        partes += [f"## {nombre}", "",
                   f"{len(usados)} países ({len(registros) - len(usados)} sin datos suficientes). "
                   f"R² = {r2:.2f}. Modelo: {nombre} ≈ {coef[0]:.2f} "
                   + " ".join(f"{'+' if c >= 0 else '−'} {abs(c):.2f} × {v}" for c, (v, _) in zip(coef[1:], variables))
                   + ".", ""]
        if not marcados:
            partes += ["Ningún país se aparta tanto.", ""]
            continue
        partes += [f"| País | {nombre} actual | Sugerido | Emigrantes (%) | IDH | Internet (%) | Alfabetización (%) "
                   "| Libertad | CPI | Comentario |",
                   "|---|---|---|---|---|---|---|---|---|---|"]
        for d, sugerido in marcados:
            comentario = celda_md(d["cg"] if clave in ("ig", "io") else d["cp"])
            partes.append(f"| {d['n']} | {d[clave]} | {sugerido:.1f} | {_dato(d['emi'], 1)} | {_dato(d['idh'], 3)} "
                          f"| {_dato(d['net'], 0)} | {_dato(d['alf'], 0)} | {d['fh'] or '—'} | {_dato(d['cpi'], 0)} "
                          f"| {comentario} |")
        partes.append("")
    return "\n".join(partes)

