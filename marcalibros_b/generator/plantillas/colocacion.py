"""Colocación de un motivo: escalado, encaje en el ancho y registro de su caja."""

from nucleo.escena import ANCHO
from .motivos import AMBIENTALES, ESCALAS, MOTIVOS


def _limites(prims):
    xs, ys = [], []
    for q in prims:
        if q["tipo"] == "poligono":
            xs += [x for x, _ in q["puntos"]]
            ys += [y for _, y in q["puntos"]]
        elif q["tipo"] == "circulo":
            xs += [q["cx"] - q["r"], q["cx"] + q["r"]]
            ys += [q["cy"] - q["r"], q["cy"] + q["r"]]
    return min(xs), min(ys), max(xs), max(ys)


def _escalar(prims, k, ancla):
    x0, y0, x1, y1 = _limites(prims)
    ax = (x0 + x1) / 2
    ay = {"suelo": y1, "centro": (y0 + y1) / 2, "arriba": y0}[ancla]
    for q in prims:
        if q["tipo"] == "poligono":
            q["puntos"] = [(round(ax + (x - ax) * k, 1), round(ay + (y - ay) * k, 1)) for x, y in q["puntos"]]
        elif q["tipo"] == "circulo":
            q["cx"], q["cy"] = round(ax + (q["cx"] - ax) * k, 1), round(ay + (q["cy"] - ay) * k, 1)
            q["r"] = round(q["r"] * k, 1)


MARGEN_LATERAL = 8


def _encajar_en_ancho(prims, ancla):
    """Si el motivo no cabe en el ancho (200 px) se reduce; después se desplaza para que no se corte."""
    x0, _, x1, _ = _limites(prims)
    maximo = ANCHO - 2 * MARGEN_LATERAL
    if x1 - x0 > maximo:
        _escalar(prims, maximo / (x1 - x0), ancla)
        x0, _, x1, _ = _limites(prims)
    dx = MARGEN_LATERAL - x0 if x0 < MARGEN_LATERAL else (ANCHO - MARGEN_LATERAL - x1 if x1 > ANCHO - MARGEN_LATERAL else 0)
    if dx:
        for q in prims:
            if q["tipo"] == "poligono":
                q["puntos"] = [(round(x + dx, 1), y) for x, y in q["puntos"]]
            elif q["tipo"] == "circulo":
                q["cx"] = round(q["cx"] + dx, 1)


def _poner_motivo(esc, rng, p, altura, nombre):
    if nombre not in MOTIVOS:
        return
    antes = len(esc.primitivas)
    MOTIVOS[nombre](esc, rng, p, altura)
    if getattr(rng, "ocultar", False):
        del esc.primitivas[antes:]  # el motivo consume el azar igual, pero no se dibuja
        return
    prims = esc.primitivas[antes:]
    if prims and nombre not in AMBIENTALES:
        if nombre in ESCALAS:
            _escalar(prims, *ESCALAS[nombre])
        _encajar_en_ancho(prims, ESCALAS.get(nombre, (1, "suelo"))[1])
    if prims:
        rng.bbox_motivo = _limites(prims)
