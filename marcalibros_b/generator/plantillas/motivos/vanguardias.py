"""Motivos de las Vanguardias."""
import math

from nucleo.escena import ALTO
from ..geometria import suelo_bajo, x_al_azar


def _avion(esc, rng, p, altura):
    """Biplano visto de lado, en el cielo."""
    x, y = x_al_azar(rng, 0.3, 0.7), rng.uniform(0.12, 0.24) * ALTO
    esc.poligono([(x - 36, y), (x - 30, y - 6), (x + 30, y - 4), (x + 44, y), (x + 30, y + 4), (x - 30, y + 6)], p["figura"])
    for dy in (-12, 12):
        esc.poligono([(x - 20, y + dy), (x + 20, y + dy), (x + 20, y + dy + 3), (x - 20, y + dy + 3)], p["figura"])
    for dx in (-14, 14):
        esc.poligono([(x + dx - 1, y - 12), (x + dx + 1, y - 12), (x + dx + 1, y + 14), (x + dx - 1, y + 14)], p["figura"])
    esc.poligono([(x - 36, y - 2), (x - 46, y - 14), (x - 40, y - 2)], p["figura"])
    esc.poligono([(x + 44, y - 12), (x + 46, y - 12), (x + 46, y + 12), (x + 44, y + 12)], p["sol"])


def _torre_eiffel(esc, rng, p, altura):
    """Torre Eiffel: perfil de celosía con el arco de la base."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    esc.poligono([(x - 30, y), (x - 24, y - 14), (x - 16, y - 60), (x - 8, y - 110), (x - 3, y - 150), (x - 1, y - 176),
                  (x + 1, y - 176), (x + 3, y - 150), (x + 8, y - 110), (x + 16, y - 60), (x + 24, y - 14), (x + 30, y),
                  (x + 20, y), (x + 14, y - 22), (x, y - 36), (x - 14, y - 22), (x - 20, y)], p["figura"])
    for dy, w in ((60, 17), (110, 9)):
        esc.poligono([(x - w, y - dy), (x + w, y - dy), (x + w, y - dy - 3), (x - w, y - dy - 3)], p["figura"])


def _guitarra(esc, rng, p, altura):
    """Guitarra cubista: dos lóbulos, boca y mástil quebrado."""
    x = x_al_azar(rng)
    y = suelo_bajo(altura, x)
    esc.circulo(x, y - 26, 20, p["figura"])
    esc.circulo(x, y - 62, 15, p["figura"])
    esc.poligono([(x - 4, y - 74), (x - 3, y - 128), (x + 5, y - 132), (x + 5, y - 74)], p["figura"])
    esc.poligono([(x - 6, y - 132), (x + 8, y - 134), (x + 8, y - 142), (x - 6, y - 140)], p["figura"])
    esc.circulo(x, y - 40, 7, p["sol"])


def _rascacielos(esc, rng, p, altura):
    """Tres rascacielos escalonados con antena."""
    x0 = x_al_azar(rng, 0.25, 0.6)
    y = suelo_bajo(altura, x0)
    for dx, w, h in ((-28, 22, 90), (0, 26, 140), (30, 22, 70)):
        x = x0 + dx
        esc.poligono([(x - w / 2, y), (x - w / 2, y - h), (x - w / 4, y - h), (x - w / 4, y - h - 10), (x + w / 4, y - h - 10),
                      (x + w / 4, y - h), (x + w / 2, y - h), (x + w / 2, y)], p["figura"])
        esc.poligono([(x - 0.8, y - h - 10), (x - 0.8, y - h - 26), (x + 0.8, y - h - 26), (x + 0.8, y - h - 10)], p["figura"])
        for k in range(int(h // 16)):
            esc.poligono([(x - 3, y - 8 - k * 16), (x - 3, y - 13 - k * 16), (x + 3, y - 13 - k * 16), (x + 3, y - 8 - k * 16)], p["sol"])


def _ojo(esc, rng, p, altura):
    """Ojo grande en el cielo: párpados en almendra, iris y pupila."""
    x, y = x_al_azar(rng, 0.35, 0.65), rng.uniform(0.12, 0.24) * ALTO
    arriba = [(round(x + u * 36, 1), round(y - 16 * (1 - u * u), 1)) for u in [i / 6 - 1 for i in range(13)]]
    abajo = [(round(x + u * 36, 1), round(y + 14 * (1 - u * u), 1)) for u in [1 - i / 6 for i in range(13)]]
    esc.poligono(arriba + abajo, p["sol"])
    esc.circulo(x, y, 11, p["figura"])
    esc.circulo(x, y, 5, p["sol"])
    esc.circulo(x - 3, y - 3, 2, p["figura"])


def _engranaje(esc, rng, p, altura):
    """Engranaje grande: disco, dientes y buje."""
    x, y = x_al_azar(rng, 0.35, 0.65), rng.uniform(0.12, 0.24) * ALTO
    r = 26
    for k in range(10):
        a = 2 * math.pi * k / 10
        c, s = math.cos(a), math.sin(a)
        esc.poligono([(round(x + c * r - s * 5, 1), round(y + s * r + c * 5, 1)), (round(x + c * (r + 11) - s * 4, 1), round(y + s * (r + 11) + c * 4, 1)),
                      (round(x + c * (r + 11) + s * 4, 1), round(y + s * (r + 11) - c * 4, 1)), (round(x + c * r + s * 5, 1), round(y + s * r - c * 5, 1))], p["figura"])
    esc.circulo(x, y, r, p["figura"])
    esc.circulo(x, y, 11, p["sol"])


MOTIVOS = {
    "avion": _avion, "torre_eiffel": _torre_eiffel, "guitarra": _guitarra, "rascacielos": _rascacielos, "ojo": _ojo,
    "engranaje": _engranaje,
}

ESCALAS = {
    "avion": (1.7, "centro"), "torre_eiffel": (1.1, "suelo"), "guitarra": (1.3, "suelo"),
    "rascacielos": (1.1, "suelo"), "ojo": (1.7, "centro"), "engranaje": (1.5, "centro"),
}
