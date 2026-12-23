"""Formas de segunda persona que AnCora casi no trae, sacadas por regla de los verbos que sí trae.

AnCora es prensa: escribe en tercera persona y casi nunca dice «quieres», «dirías»,
«romped» o «tenís». Sin verlas, el etiquetador las toma por sustantivos en plural. Aquí se
generan a partir de las formas verbales del corpus y entran como «clase» VERB (o AUX) del
perceptrón: un rasgo más, no una etiqueta fija, así que el contexto sigue mandando.

- tú: tercera persona del singular + s (quiere → quieres, diría → dirías, dirá → dirás) y
  el pretérito (llegó → llegaste, comió → comiste, y «llegastes», que es la forma antigua);
- vosotros, desde el infinitivo: romped, rompéis, romperéis, romperíais, rompisteis…;
- voseo, también desde el infinitivo: tenés, querés (rioplatense), tenís, estái (chileno);
- y los pronombres y posesivos de segunda persona (vos, os, vuestra…).

Solo se añaden formas que el corpus trae menos de 3 veces: las demás ya tienen clase propia.

Los corpus de los otros idiomas también son prensa y web, y les pasa lo mismo («tu parles»,
«du machst», «tu falavas»). `generar_otro` hace lo mismo para portugués, francés y alemán, con
reglas más cortas: las formas de tú desde la tercera persona (y, en portugués y francés, las de
vosotros desde el infinitivo), y los pronombres y posesivos de segunda persona. El inglés no
tiene formas propias de segunda persona.
"""
from collections import Counter, defaultdict

PRONOMBRES = {
    "tú": "PRON", "ti": "PRON", "te": "PRON", "contigo": "PRON", "vos": "PRON",
    "vosotros": "PRON", "vosotras": "PRON", "os": "PRON", "usted": "PRON", "ustedes": "PRON",
    "tu": "DET", "tus": "DET", "tuyo": "DET", "tuya": "DET", "tuyos": "DET", "tuyas": "DET",
    "vuestro": "DET", "vuestra": "DET", "vuestros": "DET", "vuestras": "DET",
    "vai": "VERB",  # «¿vai a ir?», voseo chileno de «ir», que no sale por regla
}
FRECUENCIA_PROPIA = 3
TILDE = {"a": "á", "e": "é", "i": "í"}


def _desde_infinitivo(raiz, vocal):
    """Formas de vosotros y de voseo de un verbo en -ar, -er o -ir."""
    t = TILDE[vocal]
    tema = raiz + vocal
    formas = [
        tema + "d",                                        # romped
        raiz + ("áis" if vocal == "a" else "éis" if vocal == "e" else "ís"),  # rompéis
        tema + "réis", tema + "ríais",                     # romperéis, romperíais
        raiz + ("asteis" if vocal == "a" else "isteis"),   # rompisteis
        raiz + ("abais" if vocal == "a" else "íais"),      # rompíais
        raiz + ("éis" if vocal == "a" else "áis"),         # subjuntivo: habléis, rompáis
        raiz + t + "s",                                    # voseo rioplatense: tenés, hablás
        raiz + ("ái" if vocal == "a" else "ís"),           # voseo chileno: hablái, tenís
    ]
    return formas


def _es_rara(cuentas, forma):
    """Si la forma sale menos de FRECUENCIA_PROPIA veces: entonces el modelo no la conoce lo bastante y conviene fijarla."""
    return sum(cuentas[forma].values()) < FRECUENCIA_PROPIA


def _contar_formas(oraciones):
    """{forma en minúsculas: Counter de etiquetas} para `oraciones` = [(palabras, etiquetas)]."""
    cuentas = defaultdict(Counter)
    for palabras, etiquetas in oraciones:
        for p, e in zip(palabras, etiquetas):
            cuentas[p.lower()][e] += 1
    return cuentas


def _etiqueta_verbal(por_etiqueta):
    """"VERB" o "AUX" si la forma es verbo (o auxiliar) en al menos el 60 % de sus apariciones; si no, None."""
    verbal = por_etiqueta["VERB"] + por_etiqueta["AUX"]
    if verbal / sum(por_etiqueta.values()) < 0.6:
        return None
    return "AUX" if por_etiqueta["AUX"] > por_etiqueta["VERB"] else "VERB"


def generar(oraciones):
    """{forma en minúsculas: "VERB" o "AUX"} para `oraciones` = [(palabras, etiquetas)]."""
    cuentas = _contar_formas(oraciones)
    nuevas = {}

    def poner(forma, etiqueta):
        if forma not in nuevas and _es_rara(cuentas, forma):
            nuevas[forma] = etiqueta

    for forma, por_etiqueta in sorted(cuentas.items()):
        etiqueta = _etiqueta_verbal(por_etiqueta)
        if etiqueta is None:
            continue
        forma = forma.replace("ír", "ir")   # oír → oir, para la regla del infinitivo
        if forma[-1:] in ("a", "e", "á") and not forma.endswith(("ar", "er", "ir")):
            poner(forma + "s", etiqueta)
        if len(forma) > 3 and forma.endswith("ió"):
            poner(forma[:-2] + "iste", etiqueta)
            poner(forma[:-2] + "istes", etiqueta)
        elif len(forma) > 3 and forma.endswith("ó"):
            poner(forma[:-1] + "aste", etiqueta)
            poner(forma[:-1] + "astes", etiqueta)
        for final, vocal in (("ar", "a"), ("er", "e"), ("ir", "i")):
            if len(forma) > 2 and forma.endswith(final):
                for nueva in _desde_infinitivo(forma[:-2], vocal):
                    poner(nueva, etiqueta)
    for forma, etiqueta in PRONOMBRES.items():
        if _es_rara(cuentas, forma):
            nuevas[forma] = etiqueta
    return dict(sorted(nuevas.items()))


PRONOMBRES_OTROS = {
    "por": {
        "tu": "PRON", "te": "PRON", "ti": "PRON", "contigo": "PRON", "vós": "PRON", "vos": "PRON",
        "convosco": "PRON", "teu": "DET", "tua": "DET", "teus": "DET", "tuas": "DET",
        "vosso": "DET", "vossa": "DET", "vossos": "DET", "vossas": "DET",
    },
    "fra": {
        "tu": "PRON", "te": "PRON", "t'": "PRON", "toi": "PRON", "-tu": "PRON", "-toi": "PRON",
        "ton": "DET", "ta": "DET", "tes": "DET",
        "tien": "PRON", "tienne": "PRON", "tiens": "PRON", "tiennes": "PRON",
    },
    "deu": {
        "du": "PRON", "dich": "PRON", "dir": "PRON", "euch": "PRON",
        "dein": "DET", "deine": "DET", "deinen": "DET", "deinem": "DET", "deiner": "DET", "deines": "DET",
        "euer": "DET", "eure": "DET", "euren": "DET", "eurem": "DET", "eurer": "DET", "eures": "DET",
    },
}


def _formas_otro(codigo, forma):
    """Formas de segunda persona que salen de una forma verbal del corpus."""
    if codigo == "por":
        formas = []
        if forma.endswith(("a", "e")) and not forma.endswith(("ar", "er", "ir")):
            formas.append(forma + "s")                     # fala → falas, falava → falavas
        for final, nueva in (("ou", "aste"), ("eu", "este"), ("iu", "iste")):
            if forma.endswith(final):
                formas.append(forma[:-2] + nueva)          # falou → falaste
        if forma.endswith("á"):
            formas.append(forma[:-1] + "ás")               # falará → falarás
        for final, vosotros, imperativo in (("ar", "ais", "ai"), ("er", "eis", "ei"), ("ir", "is", "i")):
            if forma.endswith(final) and len(forma) > 3:
                raiz = forma[:-2]
                formas += [raiz + vosotros, raiz + imperativo]   # falais, falai
        return formas
    if codigo == "fra":
        formas = []
        if forma.endswith("e") and not forma.endswith("re"):
            formas.append(forma + "s")                     # parle → parles
        if forma.endswith("ait"):
            formas.append(forma[:-1] + "s")                # parlait → parlais
        if forma.endswith("a") and len(forma) > 3:
            formas.append(forma + "s")                     # parlera → parleras, parla → parlas
        if forma.endswith("er") and len(forma) > 3:
            raiz = forma[:-2]
            formas += [raiz + "ez", raiz + "iez", forma + "ez", raiz + "es"]   # parlez, parliez, parlerez, parles
        return formas
    if codigo == "deu":
        formas = []
        if forma.endswith("t") and not forma.endswith("st") and len(forma) > 3:
            formas.append(forma[:-1] + "st")               # macht → machst
        if forma.endswith("te") and len(forma) > 4:
            formas.append(forma + "st")                    # machte → machtest
        return formas
    return []


def generar_otro(codigo, oraciones):
    """Como `generar`, para portugués, francés o alemán ({forma: "VERB" o "AUX"} y pronombres)."""
    cuentas = _contar_formas(oraciones)
    nuevas = {}
    for forma, por_etiqueta in sorted(cuentas.items()):
        etiqueta = _etiqueta_verbal(por_etiqueta)
        if etiqueta is None:
            continue
        for nueva in _formas_otro(codigo, forma):
            if nueva not in nuevas and _es_rara(cuentas, nueva):
                nuevas[nueva] = etiqueta
    for forma, etiqueta in PRONOMBRES_OTROS.get(codigo, {}).items():
        if _es_rara(cuentas, forma):
            nuevas[forma] = etiqueta
    return dict(sorted(nuevas.items()))
