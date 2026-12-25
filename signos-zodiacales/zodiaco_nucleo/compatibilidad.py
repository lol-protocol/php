"""La afinidad tradicional entre dos signos."""
from .datos import _exigir_posicion, cargar_datos

AFINIDADES = ("alta", "media", "neutra", "baja")
_COMPLEMENTARIOS = {frozenset({"fuego", "aire"}), frozenset({"tierra", "agua"})}


def compatibilidad(id_a, id_b, datos=None):
    """La afinidad tradicional entre dos signos del mismo zodiaco.

    Devuelve {"relaciones": [...], "afinidad": "alta" | "media" | "neutra" | "baja"}.
      Occidental: mismo_signo, mismo_elemento (trígono), elementos_complementarios (fuego y aire,
        tierra y agua: sextil), opuestos (a seis signos) y cuadratura (a tres signos, en tensión).
      Chino: mismo_signo, trino (三合, los tres animales de un grupo), amigos_secretos (六合) y
        choque (六冲, a seis animales).
    Es lo que dice la tradición astrológica; no tiene respaldo científico.
    """
    datos = datos or cargar_datos()
    por_id = {s["id"]: s for s in datos["signos"]}
    if id_a not in por_id or id_b not in por_id:
        raise ValueError(f"signo desconocido: {id_a if id_a not in por_id else id_b!r}")
    a, b = por_id[id_a], por_id[id_b]
    if a["tipo"] != b["tipo"]:
        raise ValueError("solo se comparan signos del mismo zodiaco (occidental con occidental, chino con chino)")
    i, j = (_exigir_posicion(s["id"], a["tipo"], datos) for s in (a, b))
    relaciones, afinidad = _occidental(a, b, i, j) if a["tipo"] == "occidental" else _chino(i, j)
    return {"relaciones": relaciones, "afinidad": afinidad}


def _distancia(i, j):
    """Los signos que separan dos posiciones de la rueda de doce, por el lado más corto (0 a 6)."""
    return min((i - j) % 12, (j - i) % 12)


def _que_se_cumplen(relaciones):
    return [nombre for nombre, se_cumple in relaciones if se_cumple]


def _occidental(a, b, i, j):
    distancia = _distancia(i, j)
    relaciones = _que_se_cumplen([
        ("mismo_signo", distancia == 0),
        ("mismo_elemento", a["elemento"] == b["elemento"]),
        ("elementos_complementarios", frozenset({a["elemento"], b["elemento"]}) in _COMPLEMENTARIOS),
        ("opuestos", distancia == 6),
        ("cuadratura", distancia == 3),
    ])
    if "opuestos" in relaciones:
        return relaciones, "media"
    if "cuadratura" in relaciones:
        return relaciones, "baja"
    return relaciones, "alta" if {"mismo_elemento", "elementos_complementarios"} & set(relaciones) else "neutra"


def _chino(i, j):
    distancia = _distancia(i, j)
    relaciones = _que_se_cumplen([
        ("mismo_signo", distancia == 0),
        ("trino", i % 4 == j % 4),
        ("amigos_secretos", (i + j) % 12 == 1),
        ("choque", distancia == 6),
    ])
    if "choque" in relaciones:
        return relaciones, "baja"
    return relaciones, "alta" if {"trino", "amigos_secretos"} & set(relaciones) else "neutra"
