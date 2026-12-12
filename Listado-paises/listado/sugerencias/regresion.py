"""Regresión lineal por mínimos cuadrados, sin dependencias."""

RIDGE = 1e-6  # regularización mínima, para que el sistema siempre tenga solución


def resolver(a, b):
    """Solución de a x = b por eliminación de Gauss con pivoteo parcial (a cuadrada)."""
    n = len(a)
    m = [fila[:] + [b[i]] for i, fila in enumerate(a)]
    for col in range(n):
        pivote = max(range(col, n), key=lambda i: abs(m[i][col]))
        if abs(m[pivote][col]) < 1e-12:
            raise ValueError("sistema singular")
        m[col], m[pivote] = m[pivote], m[col]
        for i in range(col + 1, n):
            f = m[i][col] / m[col][col]
            for j in range(col, n + 1):
                m[i][j] -= f * m[col][j]
    x = [0.0] * n
    for i in range(n - 1, -1, -1):
        x[i] = (m[i][n] - sum(m[i][j] * x[j] for j in range(i + 1, n))) / m[i][i]
    return x


def minimos_cuadrados(filas, y):
    """Coeficientes [intercepto, b1, ...] que minimizan la suma de (y - X b)^2."""
    x = [[1.0, *f] for f in filas]
    k = len(x[0])
    xtx = [[sum(r[i] * r[j] for r in x) + (RIDGE if i == j else 0.0) for j in range(k)] for i in range(k)]
    xty = [sum(r[i] * v for r, v in zip(x, y)) for i in range(k)]
    return resolver(xtx, xty)


def ajustar(registros, clave, variables):
    """(coeficientes, R², {codigo: predicción}, medias). Un dato faltante vale la media de esa
    variable entre los países que la tienen."""
    crudos = [[f(d) for _, f in variables] for d in registros]
    medias = []
    for j in range(len(variables)):
        presentes = [fila[j] for fila in crudos if fila[j] is not None]
        medias.append(sum(presentes) / len(presentes) if presentes else 0.0)
    filas = [[v if v is not None else medias[j] for j, v in enumerate(fila)] for fila in crudos]
    y = [float(d[clave]) for d in registros]
    coef = minimos_cuadrados(filas, y)
    pred = [coef[0] + sum(c * v for c, v in zip(coef[1:], fila)) for fila in filas]
    media_y = sum(y) / len(y)
    total = sum((v - media_y) ** 2 for v in y)
    r2 = 1 - sum((v - p) ** 2 for v, p in zip(y, pred)) / total if total else 1.0
    return coef, r2, {d["c"]: p for d, p in zip(registros, pred)}, medias

