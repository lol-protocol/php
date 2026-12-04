"""Comprobaciones de los datos: la taxonomía (motivos, ánimos, escenas, Gutenberg) y las frases."""


# no_disponible: la obra no está en Gutenberg (p. ej. autor bajo derechos de autor). Como
# `verificado`, solo se marca tras comprobarlo; mientras tanto, sin_verificar.
ESTADOS_GUTENBERG = {"sin_verificar", "verificado", "no_disponible"}


def validar_taxonomia(config, motivos, animos, escenas, paletas):
    """Coherencia de taxonomia.yaml con motivos, ánimos, escenas y estado de Gutenberg."""
    biblioteca = {m["id"]: m for m in motivos["motivos"] if m.get("implementado")}
    problemas, vistos = [], set()

    def revisar_gutenberg(donde, g):
        if g.get("estado") not in ESTADOS_GUTENBERG:
            problemas.append(f"{donde}: estado de Gutenberg inválido: {g.get('estado')!r}")
        elif g["estado"] == "no_disponible" and g.get("id") is not None:
            problemas.append(f"{donde}: 'no_disponible' no puede llevar id")
        elif g["estado"] != "no_disponible" and (g["estado"] == "verificado") != (g.get("id") is not None):
            problemas.append(f"{donde}: 'verificado' exige id y un id exige 'verificado'")

    for nombre, lista in animos.items():
        for p in lista:
            if p not in paletas:
                problemas.append(f"ánimo {nombre}: paleta '{p}' no existe")

    for mov in config["movimientos"]:
        for p in mov["paletas"]:
            if p not in paletas:
                problemas.append(f"{mov['id']}: paleta '{p}' no existe")
        for autor in mov["autores"]:
            base = f"{mov['id']}/{autor['id']}"
            revisar_gutenberg(base, autor["gutenberg_autor"])
            for n, obra in enumerate(autor.get("obras", []), 1):
                donde = f"{base}/{n:02d} {obra['id']}"
                if f"{base}/{obra['id']}" in vistos:
                    problemas.append(f"{donde}: obra repetida")
                vistos.add(f"{base}/{obra['id']}")
                motivo = biblioteca.get(obra["motivo"])
                if motivo is None:
                    problemas.append(f"{donde}: motivo '{obra['motivo']}' no existe o no está implementado")
                if obra.get("animo") not in animos:
                    problemas.append(f"{donde}: ánimo '{obra.get('animo')}' no existe")
                if obra.get("escena") and obra["escena"] not in escenas:
                    problemas.append(f"{donde}: escena '{obra['escena']}' no existe")
                req = (motivo or {}).get("requiere", {})
                if "animos" in req and obra.get("animo") not in req["animos"]:
                    problemas.append(f"{donde}: el motivo '{obra['motivo']}' exige ánimo {req['animos']}")
                if "escena" in req and obra.get("escena") != req["escena"]:
                    problemas.append(f"{donde}: el motivo '{obra['motivo']}' exige escena '{req['escena']}'")
                revisar_gutenberg(donde, obra["gutenberg"])
    return problemas


MUERTE_MAXIMA = 1955  # vida + 70 años: dominio público en 2026


def validar_frases(datos, soporta):
    """Frases: autores en dominio público, caracteres dibujables y estado válido."""
    problemas = []
    for mov, lista in datos["movimientos"].items():
        for q in lista:
            donde = f"{mov}: «{q['texto'][:32]}»"
            if q.get("original"):  # texto propio del proyecto: no cita a nadie
                if q["autor"] != "Marcalibros" or q["estado"] != "original":
                    problemas.append(f"{donde}: una frase original debe ser de «Marcalibros» y estado «original»")
            elif q["muerte"] > MUERTE_MAXIMA:
                problemas.append(f"{donde}: {q['autor']} murió en {q['muerte']}; sigue con derechos")
            if q["estado"] not in ("sin_verificar", "verificada", "original"):
                problemas.append(f"{donde}: estado inválido {q['estado']!r}")
            # la frase va en la fuente de su idioma; la autoría («— Autor») siempre en la latina
            falta = sorted({c for c in q["texto"] if not soporta(c, q.get("idioma"))}
                           | {c for c in q["autor"] + "—" if not soporta(c)})
            if falta:
                problemas.append(f"{donde}: la fuente no tiene {falta}")
    return problemas
