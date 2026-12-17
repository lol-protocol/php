"""La franja de texto: cielo calmado y velo hasta llegar al contraste mínimo."""
import numpy as np

from qa import MIN_CONTRASTE_TEXTO, OPACIDADES_VELO, TONOS_TEXTO, contraste_texto, mejor_texto
from nucleo.escena import ALTO

from .navegador import _recorte_franja


TRANSICION_CALMA = 80  # px que tarda el cielo en volver a su color fuera de la franja


INTENSIDADES_CALMA = (0.1, 0.2, 0.3, 0.4, 0.5, 0.6)


def _hex(rgb):
    return "#" + "".join(f"{max(0, min(255, round(v))):02X}" for v in rgb)


def _color_en(prim, y):
    """Color del degradado del cielo a la altura y (sin paradas)."""
    t = y / ALTO
    a = np.array([int(prim["arriba"][i:i + 2], 16) for i in (1, 3, 5)], float)
    z = np.array([int(prim["abajo"][i:i + 2], 16) for i in (1, 3, 5)], float)
    return a + (z - a) * t


def _calmar_cielo(esc, k, tono):
    """Lleva el cielo de la franja hacia el negro (texto claro) o el blanco (texto oscuro)
    en una proporción k, con transiciones suaves arriba y abajo: el cielo «se calma» en la
    zona de lectura en vez de taparse con un recuadro."""
    prim = next(q for q in esc.primitivas if q["tipo"] == "degradado")
    _, y0, _, y1 = esc.franja
    extremo = np.zeros(3) if tono == "claro" else np.full(3, 255.0)
    paradas = []
    for y, calma in ((y0 - TRANSICION_CALMA, False), (y0, True), (y1, True), (y1 + TRANSICION_CALMA, False)):
        y = min(max(y, 1), ALTO - 1)
        base = _color_en(prim, y)
        paradas.append((round(y / ALTO, 4), _hex(base + (extremo - base) * k if calma else base)))
    prim["paradas"] = paradas


def reservar_texto(esc):
    """Elige el tono de texto de la franja. Si ninguno llega al contraste mínimo, primero
    calma el cielo en la franja (lo oscurece o aclara con transiciones suaves); solo si eso
    no basta, hornea un velo translúcido dentro de la franja.
    Devuelve (tono, contraste, opacidad_del_velo, calma)."""
    tono, ratio = mejor_texto(_recorte_franja(esc))
    if ratio >= MIN_CONTRASTE_TEXTO:
        return tono, ratio, 0.0, 0.0
    prim = next(q for q in esc.primitivas if q["tipo"] == "degradado")
    for k in INTENSIDADES_CALMA:
        pruebas = []
        for t in TONOS_TEXTO:
            _calmar_cielo(esc, k, t)
            pruebas.append((contraste_texto(_recorte_franja(esc), t), t))
        r, t = max(pruebas)
        if r >= MIN_CONTRASTE_TEXTO:
            _calmar_cielo(esc, k, t)
            return t, r, 0.0, k
    prim.pop("paradas", None)  # el problema no es el cielo (hay elementos en la franja): velo
    x0, y0, x1, y1 = esc.franja
    contrario = {"claro": "oscuro", "oscuro": "claro"}
    for op in OPACIDADES_VELO:
        pruebas = []
        for t in TONOS_TEXTO:
            esc.velo(x0, y0, x1, y1, TONOS_TEXTO[contrario[t]], op)
            pruebas.append((contraste_texto(_recorte_franja(esc), t), t))
            esc.primitivas.pop()
        r, t = max(pruebas)
        if r >= MIN_CONTRASTE_TEXTO or op == OPACIDADES_VELO[-1]:  # el último se acepta aunque no llegue
            esc.velo(x0, y0, x1, y1, TONOS_TEXTO[contrario[t]], op)
            return t, r, op, 0.0
