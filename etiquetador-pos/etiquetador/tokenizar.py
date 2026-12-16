"""Tokenizador de español: parte un texto en oraciones, tokens y palabras.

Sigue las convenciones de UD_Spanish-AnCora, el corpus con que se entrena el modelo:

- La puntuación va aparte («¿», «,», «"», «...»), y «%» también.
- Los números con punto o coma de miles o decimales son un solo token («10.000», «3,5»).
- Las abreviaturas conocidas y las iniciales («Sr.», «EE.UU.», «J.») guardan su punto.
- «del» y «al» son un token con dos palabras: «de» + «el», «a» + «el».
- Un infinitivo o un gerundio con pronombres pegados se parte cuando su raíz es un verbo
  conocido: «hacerlo» → «hacer» + «lo», «diciéndole» → «diciendo» + «le». Las formas
  partidas que trae el corpus se usan tal cual (`contracciones` del modelo); el resto, por
  regla, solo si la raíz está en `verbos` (infinitivos y gerundios vistos como VERB o AUX).
  El imperativo («dímelo») no se parte.

Cada token guarda dónde empieza y termina en el texto original, para colorear el texto sin
reconstruirlo.
"""
import re
import unicodedata

ABREVIATURAS = {
    "sr.", "sra.", "srta.", "sres.", "dr.", "dra.", "drs.", "lic.", "ing.", "prof.", "dña.",
    "ud.", "uds.", "vd.", "vds.", "etc.", "p.ej.", "pág.", "págs.", "núm.", "nº.", "art.", "arts.",
    "cap.", "fig.", "vol.", "tel.", "av.", "avda.", "c/.", "km.", "kg.", "gr.", "aprox.", "máx.",
    "mín.", "ee.uu.", "s.a.", "s.l.", "a.c.", "d.c.", "a.m.", "p.m.", "ej.", "cía.", "pza.",
    "dpto.", "depto.", "gral.", "excmo.", "excma.", "ilmo.", "ilma.", "sto.", "sta.", "nro.",
}

CLITICOS = ("me", "te", "se", "nos", "os", "lo", "la", "los", "las", "le", "les")
_CLITICO = "(?:" + "|".join(sorted(CLITICOS, key=len, reverse=True)) + ")"
# raíz (infinitivo o gerundio) + uno o dos pronombres
_VERBO_CLITICO = re.compile(
    r"^(?P<raiz>\w+?(?:ar|er|ir|ár|ér|ír|ndo|yendo|ándo|éndo|yéndo))"
    r"(?P<c1>" + _CLITICO + r")(?P<c2>" + _CLITICO + r")?$"
)

_PATRON = re.compile(
    r"""
    (?P<url>https?://[^\s<>"«»]+[^\s<>"«».,;:!?)\]])
  | (?P<correo>[\w.+-]+@[\w-]+(?:\.[\w-]+)+)
  | (?P<siglas>(?:[A-ZÁÉÍÓÚÑ]\.){2,}|[A-Za-zÁÉÍÓÚÑáéíóúñ]+\.(?:[A-Za-zÁÉÍÓÚÑáéíóúñ]+\.)+)
  | (?P<numero>\d+(?:[.,:]\d+)*(?:[ºª])?)
  | (?P<palabra>[^\W\d_](?:[^\W_]|[-'’](?=[^\W\d_]))*(?:\.(?!\.))?)
  | (?P<puntos>\.{2,}|…)
  | (?P<otro>\S)
    """,
    re.VERBOSE,
)

_FIN_ORACION = {".", "!", "?", "...", "…", "!!", "?!"}
_CIERRES = {'"', "»", "”", "’", ")", "]", "'"}


def sin_tilde(texto):
    """Quita las tildes (no la diéresis ni la eñe): «diciéndole» → «diciendole»."""
    salida = []
    for c in unicodedata.normalize("NFD", texto):
        if c == "́":
            continue
        salida.append(c)
    return unicodedata.normalize("NFC", "".join(salida))


def _con_mayusculas(como, partes):
    """Copia el uso de mayúsculas de `como` (el token original) a las partes en minúscula."""
    if como.isupper() and len(como) > 1:
        return [p.upper() for p in partes]
    if como[:1].isupper():
        return [partes[0][:1].upper() + partes[0][1:]] + partes[1:]
    return partes


class Tokenizador:
    def __init__(self, contracciones=None, verbos=None):
        # forma en minúscula -> lista de palabras en minúscula
        self.contracciones = {"del": ["de", "el"], "al": ["a", "el"]}
        self.contracciones.update(contracciones or {})
        self.verbos = set(verbos or ())

    def partir(self, forma):
        """Palabras sintácticas de un token: ["hacer", "lo"] para «hacerlo»."""
        minus = forma.lower()
        partes = self.contracciones.get(minus)
        if partes is None:
            partes = self._partir_cliticos(minus)
        if partes is None:
            return [forma]
        # Si las partes juntas son la forma original, se cortan del original (así se
        # conservan mayúsculas sueltas); si no (cambió una tilde), se copia el patrón.
        if "".join(partes) == minus:
            salida, i = [], 0
            for p in partes:
                salida.append(forma[i:i + len(p)])
                i += len(p)
            return salida
        return _con_mayusculas(forma, list(partes))

    def _partir_cliticos(self, minus):
        m = _VERBO_CLITICO.match(minus)
        if not m:
            return None
        raiz = m.group("raiz")
        cliticos = [c for c in (m.group("c1"), m.group("c2")) if c]
        for candidata in (raiz, sin_tilde(raiz)):
            if candidata in self.verbos:
                return [candidata] + cliticos
        return None

    def tokens(self, texto):
        """Lista de (forma, inicio, fin, espacio_despues) en el orden del texto."""
        salida = []
        for m in _PATRON.finditer(texto):
            forma, inicio, fin = m.group(), m.start(), m.end()
            if m.lastgroup == "palabra" and forma.endswith("."):
                if forma.lower() not in ABREVIATURAS and not re.fullmatch(r"[A-ZÁÉÍÓÚÑ]\.", forma):
                    salida.append([forma[:-1], inicio, fin - 1])
                    salida.append([".", fin - 1, fin])
                    continue
            salida.append([forma, inicio, fin])
        resultado = []
        for i, (forma, inicio, fin) in enumerate(salida):
            siguiente = salida[i + 1][1] if i + 1 < len(salida) else len(texto)
            resultado.append((forma, inicio, fin, siguiente > fin))
        return resultado

    def oraciones(self, texto):
        """Parte el texto en oraciones; cada una es la lista de tokens de `tokens()`."""
        oraciones, actual = [], []
        todos = self.tokens(texto)
        for i, tok in enumerate(todos):
            actual.append(tok)
            if tok[0] in _FIN_ORACION:
                # las comillas o paréntesis que cierran van con la oración que termina
                j = i + 1
                if j < len(todos) and todos[j][0] in _CIERRES and not tok[3]:
                    continue
                oraciones.append(actual)
                actual = []
            elif tok[0] in _CIERRES and len(actual) > 1 and actual[-2][0] in _FIN_ORACION:
                oraciones.append(actual)
                actual = []
        if actual:
            oraciones.append(actual)
        return oraciones
