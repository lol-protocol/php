"""Ayudas para escribir los informes Markdown de evaluar.py y evaluar_literario.py: porcentajes, miles y tablas.

Antes cada informe armaba a mano la cabecera, el `|---|---|` y cada fila, y los dos tenían su copia de `_pct`.
"""


def porcentaje(parte, total):
    """`parte` sobre `total` en %; 0 si `total` es 0."""
    return 100.0 * parte / total if total else 0.0


def miles(n):
    """El entero con punto de miles: 12345 → «12.345»."""
    return f"{n:,}".replace(",", ".")


def tabla(cabecera, filas):
    """Una tabla Markdown como lista de líneas: la cabecera, el separador y una línea por fila (listas de celdas ya escritas)."""
    return ["| " + " | ".join(cabecera) + " |", "|" + "---|" * len(cabecera),
            *["| " + " | ".join(str(c) for c in fila) + " |" for fila in filas]]


def tabla_confusiones(confusiones, maximo):
    """Las `maximo` confusiones más frecuentes ({(debía, salió): veces}): de mayor a menor y, si empatan, por orden alfabético."""
    ordenadas = sorted(confusiones.items(), key=lambda x: (-x[1], x[0]))[:maximo]
    return tabla(["Debía ser", "Salió", "Veces"], [(verdad, salio, veces) for (verdad, salio), veces in ordenadas])


def tabla_fuentes(fuentes):
    """Palabras y porcentaje de correctas por fuente ({fuente: (bien, total)}), por orden alfabético."""
    return tabla(["Fuente", "Palabras", "Correctas"],
                 [(fuente, total, f"{porcentaje(bien, total):.1f} %") for fuente, (bien, total) in sorted(fuentes.items())])
