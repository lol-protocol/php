"""Los colores de la marca y los tokens por movimiento (con el contraste mínimo del acento)."""
from nucleo.color import contraste, mezclar as _mezcla
from plantillas import PALETAS


TINTA, PAPEL, ACENTO = "#1E2A38", "#F4EEE1", "#C98B3A"


PALETA_DE = {
    "romanticismo": "atardecer", "gotico": "cripta", "realismo-magico": "tropico", "realismo": "ceniza",
    "naturalismo": "barro", "modernismo": "jade", "vanguardias": "primarios", "barroco": "carmesi",
    "clasicismo": "marmol", "simbolismo": "mistico",
    "renacimiento": "toscana", "ilustracion": "razon", "expresionismo": "grito", "surrealismo": "delirio", "oriente": "bermellon",
}


MIN_ACENTO = 4.5  # contraste mínimo del acento sobre papel (texto de interfaz)


def acento_sobre_papel(pal):
    """Primer color de la paleta con contraste suficiente sobre papel; si ninguno, oscurece el de la cerca."""
    for clave in ("cerca", "lejos", "cielo_alto"):
        if contraste(pal[clave], PAPEL) >= MIN_ACENTO:
            return pal[clave]
    color = pal["cerca"]
    for k in range(1, 21):
        color = _mezcla(pal["cerca"], "#000000", k / 20)
        if contraste(color, PAPEL) >= MIN_ACENTO:
            return color
    return color


def tokens():
    movs = {}
    for mov, nombre in PALETA_DE.items():
        pal = PALETAS[nombre]
        ac = acento_sobre_papel(pal)
        movs[mov] = {"paleta": nombre, "acento": ac, "sobre_acento": "#FFFFFF" if contraste(ac, "#FFFFFF") >= contraste(ac, TINTA) else TINTA,
                     "cielo_alto": pal["cielo_alto"], "cielo_bajo": pal["cielo_bajo"]}
    return {
        "version": 1,
        "base": {"tinta": TINTA, "papel": PAPEL, "acento": ACENTO, "tinta_suave": _mezcla(TINTA, PAPEL, 0.35)},
        "tipografia": {"titulo": "Liberation Serif Italic (OFL)", "interfaz": "sistema (system-ui)"},
        "contraste_minimo_acento_sobre_papel": MIN_ACENTO,
        "movimientos": movs,
    }
