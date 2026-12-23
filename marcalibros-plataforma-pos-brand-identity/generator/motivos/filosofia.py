"""Motivos de «Filosofía y ensayo» (tipo de texto)."""
import math

from .trazos import H, TAU, W, _arco, _colocar, _elipse_linea, estrella, _puntos_repartidos


def laberinto(r, c1, c2, fondo):
    """Laberinto de muros rectos con la ruta de salida resaltada."""
    celda = 40
    cols, filas = W // celda, H // celda
    inicio_j, fin_j = r.randrange(filas), r.randrange(filas)
    visitado = {(0, inicio_j)}
    pila = [(0, inicio_j)]
    abierto, padre = set(), {}
    while pila:
        i, j = pila[-1]
        vecinos = [(i + di, j + dj) for di, dj in ((1, 0), (-1, 0), (0, 1), (0, -1))
                   if 0 <= i + di < cols and 0 <= j + dj < filas and (i + di, j + dj) not in visitado]
        if not vecinos:
            pila.pop()
            continue
        nxt = r.choice(vecinos)
        abierto.add((min((i, j), nxt), max((i, j), nxt)))
        padre[nxt] = (i, j)
        visitado.add(nxt)
        pila.append(nxt)
    ruta, c = [], (cols - 1, fin_j)
    while c != (0, inicio_j):
        ruta.append(((c[0] + 0.5) * celda, (c[1] + 0.5) * celda))
        c = padre[c]
    ruta += [((c[0] + 0.5) * celda, (c[1] + 0.5) * celda), (-celda / 2, (inicio_j + 0.5) * celda)]
    ruta.insert(0, (W + celda / 2, (fin_j + 0.5) * celda))
    muros = []
    for i in range(cols - 1):                       # muros verticales
        j = 0
        while j < filas:
            if ((i, j), (i + 1, j)) in abierto:
                j += 1
                continue
            j0 = j
            while j < filas and ((i, j), (i + 1, j)) not in abierto:
                j += 1
            muros.append(("line", [((i + 1) * celda, j0 * celda), ((i + 1) * celda, j * celda)], c1, 3))
    for j in range(filas - 1):                      # muros horizontales
        i = 0
        while i < cols:
            if ((i, j), (i, j + 1)) in abierto:
                i += 1
                continue
            i0 = i
            while i < cols and ((i, j), (i, j + 1)) not in abierto:
                i += 1
            muros.append(("line", [(i0 * celda, (j + 1) * celda), (i * celda, (j + 1) * celda)], c1, 3))
    marco = [("line", [(0, 1.5), (W, 1.5)], c1, 3), ("line", [(0, H - 1.5), (W, H - 1.5)], c1, 3)]
    for x, j in ((1.5, inicio_j), (W - 1.5, fin_j)):
        if j > 0:
            marco.append(("line", [(x, 0), (x, j * celda)], c1, 3))
        if j < filas - 1:
            marco.append(("line", [(x, (j + 1) * celda), (x, H)], c1, 3))
    meta = [("circle", celda / 2, (inicio_j + 0.5) * celda, 8, c1), estrella(W - celda / 2, (fin_j + 0.5) * celda, 13, c1, 5, 0.45)]
    return [("line", ruta, c2, 8)] + muros + marco + meta


def _esfera_armilar(cx, cy, rad, ang, c1, c2):
    figs = [("ring", cx, cy, rad, c1, 2.6)]
    for k in (0.38, 0.72):
        figs.append(("line", _elipse_linea(cx, cy, rad * k, rad, ang, 18), c2, 2))
    figs.append(("line", _elipse_linea(cx, cy, rad, rad * 0.28, ang, 20), c1, 2.4))
    figs.append(("line", _elipse_linea(cx, cy, rad, rad * 0.28, ang + 0.5, 20), c2, 2))
    figs.append(("line", _colocar([(0, -rad * 1.18), (0, rad * 1.18)], cx, cy, ang), c1, 2.4))
    figs.append(("circle", cx, cy, rad * 0.13, c1))
    return figs


def esfera_armilar(r, c1, c2, fondo):
    """Esferas armilares: anillos cruzados que representan el cielo, unidos por un hilo."""
    n = r.randint(3, 4)
    centros, paso = _puntos_repartidos(r, n, 90)
    figs = [("line", [(0, 100), (W, 100)], c2, 1.6)]
    for cx in centros:
        figs += _esfera_armilar(cx, 100, min(r.uniform(58, 80), paso * 0.4), r.uniform(-0.45, 0.45), c1, c2)
    return figs


def puertas(r, c1, c2, fondo):
    """Puertas con arco redondo, cada una dentro de otra, que invitan a seguir pasando."""
    n = r.randint(3, 5)
    centros, paso = _puntos_repartidos(r, n, 70)
    figs = []
    for cx in centros:
        w0, h0 = min(r.uniform(120, 170), paso * 0.8), r.uniform(170, 192)
        k = r.randint(4, 6)
        dx = r.uniform(-4, 4)
        for i in range(k):
            f = 1 - i * 0.17
            rr = w0 * f / 2
            xc = cx + dx * i
            yc = H - h0 * f + rr
            pts = [(xc - rr, H + 2), (xc - rr, yc)] + _arco(xc, yc, rr, math.pi, TAU, 10) + [(xc + rr, H + 2)]
            if i == k - 1:
                figs.append(("poly", pts, c1))
            else:
                figs.append(("line", pts, c1 if i % 2 == 0 else c2, 3 if i % 2 == 0 else 2.2))
    return figs


def red_de_ideas(r, c1, c2, fondo):
    """Red de ideas: nodos de distinto peso unidos por líneas entre los más cercanos."""
    pts = []
    for _ in range(4000):
        if len(pts) >= r.randint(30, 36):
            break
        p = (r.uniform(14, W - 14), r.uniform(14, H - 14))
        if all((p[0] - q[0]) ** 2 + (p[1] - q[1]) ** 2 > 58 ** 2 for q in pts):
            pts.append(p)
    aristas, grado = set(), [0] * len(pts)
    for i, p in enumerate(pts):
        cerca = sorted(range(len(pts)), key=lambda j: (pts[j][0] - p[0]) ** 2 + (pts[j][1] - p[1]) ** 2)[1:r.randint(3, 4)]
        for j in cerca:
            if (pts[j][0] - p[0]) ** 2 + (pts[j][1] - p[1]) ** 2 < 150 ** 2:
                aristas.add((min(i, j), max(i, j)))
    figs = [("line", [pts[a], pts[b]], c2, 1.6) for a, b in sorted(aristas)]
    for a, b in aristas:
        grado[a] += 1
        grado[b] += 1
    nodos, aros = [], []
    for i, (x, y) in enumerate(pts):
        nodos.append(("circle", x, y, 3.5 + min(grado[i], 5) * 1.1, c1 if i % 3 else c2))
        if grado[i] >= 4:
            aros.append(("ring", x, y, 15, c1, 2))
    return figs + nodos + aros


# Identificador: (nombre que ven las personas, función que lo dibuja). El orden decide qué variantes usa cada uno.
MOTIVOS = {
    "laberinto": ("Laberinto", laberinto),
    "esfera_armilar": ("Esfera armilar", esfera_armilar),
    "puertas": ("Puertas", puertas),
    "red_de_ideas": ("Red de ideas", red_de_ideas),
}
