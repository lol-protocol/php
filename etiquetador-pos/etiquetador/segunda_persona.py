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


def generar(oraciones):
    """{forma en minúsculas: "VERB" o "AUX"} para `oraciones` = [(palabras, etiquetas)]."""
    cuentas = defaultdict(Counter)
    for palabras, etiquetas in oraciones:
        for p, e in zip(palabras, etiquetas):
            cuentas[p.lower()][e] += 1

    def rara(forma):
        return sum(cuentas[forma].values()) < FRECUENCIA_PROPIA

    nuevas = {}

    def poner(forma, etiqueta):
        if forma not in nuevas and rara(forma):
            nuevas[forma] = etiqueta

    for forma, por_etiqueta in sorted(cuentas.items()):
        verbal = por_etiqueta["VERB"] + por_etiqueta["AUX"]
        if verbal / sum(por_etiqueta.values()) < 0.6:
            continue
        etiqueta = "AUX" if por_etiqueta["AUX"] > por_etiqueta["VERB"] else "VERB"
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
        if rara(forma):
            nuevas[forma] = etiqueta
    return dict(sorted(nuevas.items()))
