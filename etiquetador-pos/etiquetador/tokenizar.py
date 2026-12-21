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

Para otros idiomas, `reglas` (un `Idioma` de idiomas.py) cambia lo que es propio del español:
los clíticos verbales solo se parten en español; en francés se separa la elisión («l'homme» →
«l'» + «homme») y el pronombre de la inversión («dit-il» → «dit» + «-il», «a-t-il» → «a» +
«-t-il»), en inglés los sufijos con apóstrofo («Bush's» → «Bush» + «'s», «shouldn't» →
«should» + «n't»), y las abreviaturas son las que el entrenamiento encontró en el corpus.
Las contracciones («du», «zum», «do») salen del corpus en todos.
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

# En los demás idiomas, además: emoticonos («:-)») y signos repetidos («``», «''», «--»,
# «!!!») como un solo token, que es como los escriben sus corpus; y, si el idioma lo pide,
# el guion entre palabras como token aparte («al-Qaeda» → «al» «-» «Qaeda»).
_EXTRA_OTROS = r"""
    (?P<emoticono>[:;]-?[()DPp](?!\w))
  | (?P<repetido>(?P<signo>[-`'!?*=_~])(?P=signo)+)
  | """
_PALABRA = r"(?P<palabra>[^\W\d_](?:[^\W_]|[-'’](?=[^\W\d_]))*(?:\.(?!\.))?)"
_PALABRA_SIN_GUION = r"(?P<palabra>[^\W\d_](?:[^\W_]|['’](?=[^\W\d_]))*(?:\.(?!\.))?)"
assert _PALABRA in _PATRON.pattern
_PATRON_OTROS = re.compile(_EXTRA_OTROS + _PATRON.pattern.lstrip("\n"), re.VERBOSE)
_PATRON_GUIONES = re.compile(
    _EXTRA_OTROS + _PATRON.pattern.lstrip("\n").replace(_PALABRA, _PALABRA_SIN_GUION), re.VERBOSE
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
    def __init__(self, contracciones=None, verbos=None, reglas=None, abreviaturas=None):
        # reglas: Idioma de idiomas.py; sin él, las del español (como antes de haber más idiomas)
        self.reglas = reglas
        espanol = reglas is None or reglas.codigo == "spa"
        # forma en minúscula -> lista de palabras en minúscula
        self.contracciones = {"del": ["de", "el"], "al": ["a", "el"]} if espanol else {}
        self.contracciones.update(contracciones or {})
        self.verbos = set(verbos or ())
        self.cliticos_verbales = espanol or reglas.cliticos_verbales
        self.abreviaturas = ABREVIATURAS if abreviaturas is None else {a.lower() for a in abreviaturas}
        self.elisiones = tuple(reglas.elisiones) if reglas else ()
        self.no_elidir = {n.lower() for n in reglas.no_elidir} if reglas else set()
        self.sufijos_apostrofo = tuple(reglas.sufijos_apostrofo) if reglas else ()
        # los más largos primero: «-t-il» antes que «-il»
        self.pronombres_guion = tuple(sorted(reglas.pronombres_guion, key=len, reverse=True)) if reglas else ()
        self.no_partir_guion = {n.lower() for n in reglas.no_partir_guion} if reglas else set()
        if espanol:
            self.patron = _PATRON
        else:
            self.patron = _PATRON_GUIONES if reglas.separar_guiones else _PATRON_OTROS

    def partir(self, forma):
        """Palabras sintácticas de un token: ["hacer", "lo"] para «hacerlo»."""
        minus = forma.lower()
        partes = self.contracciones.get(minus)
        if partes is None and self.cliticos_verbales:
            partes = self._partir_cliticos(minus)
        if partes is None and self.sufijos_apostrofo:
            partes = self._partir_sufijo_apostrofo(minus)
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

    def _partir_sufijo_apostrofo(self, minus):
        """«bush's» → ["bush", "'s"]; «shouldn't» → ["should", "n't"] (con ' o ’)."""
        recta = minus.replace("’", "'")
        for sufijo in self.sufijos_apostrofo:
            if recta.endswith(sufijo) and len(recta) > len(sufijo):
                corte = len(minus) - len(sufijo)
                return [minus[:corte], minus[corte:]]
        return None

    def _partir_elision(self, forma):
        """«l'homme» → ["l'", "homme"] (francés); None si no lleva elisión."""
        recta = forma.lower().replace("’", "'")
        if recta in self.no_elidir:
            return None
        for elision in self.elisiones:
            if recta.startswith(elision) and len(recta) > len(elision):
                return [forma[:len(elision)], forma[len(elision):]]
        return None

    def tokens(self, texto):
        """Lista de (forma, inicio, fin, espacio_despues) en el orden del texto."""
        salida = []
        for m in self.patron.finditer(texto):
            forma, inicio, fin = m.group(), m.start(), m.end()
            if m.lastgroup == "palabra" and forma.endswith("."):
                if forma.lower() not in self.abreviaturas and not re.fullmatch(r"[A-ZÁÉÍÓÚÑ]\.", forma):
                    salida.extend(self._con_elision(forma[:-1], inicio))
                    salida.append([".", fin - 1, fin])
                    continue
            if m.lastgroup == "palabra":
                salida.extend(self._con_elision(forma, inicio))
                continue
            salida.append([forma, inicio, fin])
        resultado = []
        for i, (forma, inicio, fin) in enumerate(salida):
            siguiente = salida[i + 1][1] if i + 1 < len(salida) else len(texto)
            resultado.append((forma, inicio, fin, siguiente > fin))
        return resultado

    def _partir_guion(self, forma):
        """«dit-il» → ["dit", "-il"]; «allez-vous-en» → ["allez", "-vous", "-en"] (francés)."""
        partes = []
        while forma.lower() not in self.no_partir_guion:
            minus = forma.lower()
            sufijo = next((p for p in self.pronombres_guion if minus.endswith(p) and len(minus) > len(p)), None)
            if sufijo is None or forma[-len(sufijo) - 1] == "-":
                break
            partes.insert(0, forma[-len(sufijo):])
            forma = forma[:-len(sufijo)]
        return [forma] + partes

    def _con_elision(self, forma, inicio):
        """La palabra como tokens [forma, inicio, fin], según la elisión y la inversión."""
        piezas = self._partir_guion(forma) if self.pronombres_guion else [forma]
        partes = self._partir_elision(piezas[0]) if self.elisiones else None
        piezas = (partes or [piezas[0]]) + piezas[1:]
        salida = []
        for pieza in piezas:
            salida.append([pieza, inicio, inicio + len(pieza)])
            inicio += len(pieza)
        return salida

    def _fin_oracion(self, forma):
        if forma in _FIN_ORACION:
            return True
        # «!!!», «?!?» en los idiomas que los dejan juntos
        return self.patron is not _PATRON and len(forma) > 1 and set(forma) <= {"!", "?"}

    def oraciones(self, texto):
        """Parte el texto en oraciones; cada una es la lista de tokens de `tokens()`."""
        oraciones, actual = [], []
        todos = self.tokens(texto)
        for i, tok in enumerate(todos):
            actual.append(tok)
            if self._fin_oracion(tok[0]):
                # las comillas o paréntesis que cierran van con la oración que termina
                j = i + 1
                if j < len(todos) and todos[j][0] in _CIERRES and not tok[3]:
                    continue
                oraciones.append(actual)
                actual = []
            elif tok[0] in _CIERRES and len(actual) > 1 and self._fin_oracion(actual[-2][0]):
                oraciones.append(actual)
                actual = []
        if actual:
            oraciones.append(actual)
        return oraciones
