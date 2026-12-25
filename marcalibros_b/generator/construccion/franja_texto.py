"""La franja de texto: cielo calmado y velo hasta llegar al contraste mínimo."""
import numpy as np

from qa import MIN_CONTRASTE_TEXTO, OPACIDADES_VELO, TONOS_TEXTO, color_contrario, contraste_texto, mejor_texto
from nucleo.color import a_hex, rgb
from nucleo.escena import ALTO
from nucleo.muestreo import franja_colores


TRANSICION_CALMA = 80  # px que tarda el cielo en volver a su color fuera de la franja


INTENSIDADES_CALMA = (0.1, 0.2, 0.3, 0.4, 0.5, 0.6)


def _color_en(prim, y):
    """Color del degradado del cielo a la altura y (sin paradas)."""
    a, z = np.array(rgb(prim["arriba"]), float), np.array(rgb(prim["abajo"]), float)
    return a + (z - a) * (y / ALTO)


def _cielo(esc):
    return next(q for q in esc.primitivas if q["tipo"] == "degradado")


def calmar_cielo(esc, k, tono):
    """Lleva el cielo de la franja hacia el negro (texto claro) o el blanco (texto oscuro)
    en una proporción k, con transiciones suaves arriba y abajo: el cielo «se calma» en la
    zona de lectura en vez de taparse con un recuadro."""
    prim = _cielo(esc)
    _, y0, _, y1 = esc.franja
    extremo = np.zeros(3) if tono == "claro" else np.full(3, 255.0)
    paradas = []
    for y, calma in ((y0 - TRANSICION_CALMA, False), (y0, True), (y1, True), (y1 + TRANSICION_CALMA, False)):
        y = min(max(y, 1), ALTO - 1)
        base = _color_en(prim, y)
        paradas.append((round(y / ALTO, 4), a_hex(base + (extremo - base) * k if calma else base)))
    prim["paradas"] = paradas


def _mejor_tono(esc, preparar, deshacer=lambda: None):
    """(contraste, tono) del texto que mejor se lee tras `preparar(tono)` la franja; `deshacer` la deja como estaba."""
    pruebas = []
    for t in TONOS_TEXTO:
        preparar(t)
        pruebas.append((contraste_texto(franja_colores(esc), t), t))
        deshacer()
    return max(pruebas)


def reservar_texto(esc):
    """Elige el tono de texto de la franja. Si ninguno llega al contraste mínimo, primero
    calma el cielo en la franja (lo oscurece o aclara con transiciones suaves); solo si eso
    no basta, hornea un velo translúcido dentro de la franja.
    Devuelve (tono, contraste, opacidad_del_velo, calma)."""
    tono, ratio = mejor_texto(franja_colores(esc))
    if ratio >= MIN_CONTRASTE_TEXTO:
        return tono, ratio, 0.0, 0.0
    prim = _cielo(esc)
    for k in INTENSIDADES_CALMA:
        r, t = _mejor_tono(esc, lambda t, k=k: calmar_cielo(esc, k, t))
        if r >= MIN_CONTRASTE_TEXTO:
            calmar_cielo(esc, k, t)
            return t, r, 0.0, k
    prim.pop("paradas", None)  # el problema no es el cielo (hay elementos en la franja): velo
    def velar(tono, op):
        esc.velo(*esc.franja, color_contrario(tono), op)

    for op in OPACIDADES_VELO:
        r, t = _mejor_tono(esc, lambda t, op=op: velar(t, op), esc.primitivas.pop)
        if r >= MIN_CONTRASTE_TEXTO or op == OPACIDADES_VELO[-1]:  # el último se acepta aunque no llegue
            velar(t, op)
            return t, r, op, 0.0
