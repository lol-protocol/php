"""Los idiomas que el etiquetador sabe etiquetar, con el corpus de cada uno.

Cada idioma se entrena con un treebank de Universal Dependencies fijado por versión y commit,
y se evalúa con su parte de prueba. Solo entran treebanks cuya licencia permite entrenar un
modelo y distribuirlo, también en un producto comercial: CC BY o CC BY-SA, nunca NC
(no comercial) ni corpus cuyo texto no se distribuye.

Los códigos son ISO 639-3, como en el resto del repositorio. `lexico` es el código de dos
letras del léxico de colores de Listado-colores (solo hay categorías para «es» y «en»).

El orden después del español sigue `Listado-paises/informes/tabla_pos.md`: la suma de la
prioridad POS de los países cuya lengua local es cada idioma (inglés, árabe, francés,
portugués, alemán). El árabe queda fuera: UD_Arabic-PADT es CC BY-NC-SA 3.0 (no comercial)
y UD_Arabic-NYUAD no trae el texto (hay que comprarlo al LDC). Ver idiomas.md.

Además del treebank principal, un idioma puede traer otros (`extra`): de ficción, para medir el
etiquetador en texto literario (evaluar_literario.py) y, si traen parte de entrenamiento, para
sumarla al entrenar (entrenar.py). Con la misma regla de licencias.
"""
from dataclasses import dataclass, field


class _DeUnCorpus:
    """Lo que comparten un idioma y un treebank extra: de dónde se baja el corpus y cómo se llaman sus archivos.

    Pide los campos `corpus` y `prefijo` de la clase que lo use.
    """

    @property
    def repositorio(self):
        return f"https://github.com/UniversalDependencies/{self.corpus}"

    def archivo(self, parte):
        """Nombre del archivo de una parte del corpus: train, dev o test."""
        return f"{self.prefijo}-ud-{parte}.conllu"


@dataclass(frozen=True)
class Treebank(_DeUnCorpus):
    """Un treebank de UD fijado por versión y commit, además del principal de un idioma."""
    corpus: str            # nombre en Universal Dependencies
    prefijo: str           # de los archivos: pt_alienista-ud-test.conllu
    version: str
    commit: str
    licencia: str
    url_licencia: str
    cita: str
    obra: str              # qué texto trae, para los informes
    partes: tuple = ("test",)
    entrenar: bool = False                 # su parte train se suma al entrenamiento
    convenciones: str = ""                 # si anota distinto que el principal (ver etiquetador/porttinari.py)

    @property
    def archivos(self):
        return tuple(self.archivo(p) for p in self.partes)


@dataclass(frozen=True)
class Idioma(_DeUnCorpus):
    codigo: str            # ISO 639-3
    nombre: str            # en español, para los informes
    corpus: str            # nombre del treebank en Universal Dependencies
    prefijo: str           # de los archivos: es_ancora-ud-train.conllu
    version: str           # etiqueta del repositorio del treebank
    commit: str            # commit al que apunta esa etiqueta
    licencia: str
    url_licencia: str
    cita: str              # a quién atribuir el corpus (y el modelo, que es obra derivada)
    lexico: str = ""       # código del léxico de colores, si lo hay
    # reglas del tokenizador (ver tokenizar.py)
    cliticos_verbales: bool = False                 # «hacerlo» → «hacer» + «lo» (español)
    elisiones: tuple = ()                           # «l'homme» → «l'» + «homme» (francés)
    no_elidir: tuple = ()                           # palabras con apóstrofo que no se parten
    sufijos_apostrofo: tuple = ()                   # «Bush's» → «Bush» + «'s» (inglés)
    separar_guiones: bool = False                   # «al-Qaeda» → «al» + «-» + «Qaeda» (inglés, alemán)
    pronombres_guion: tuple = ()                    # «dit-il» → «dit» + «-il» (francés)
    no_partir_guion: tuple = ()                     # palabras con guion que no se parten («rendez-vous»)
    abreviaturas: frozenset = field(default_factory=frozenset)
    extra: tuple = ()                               # otros treebanks (Treebank): ficción, sobre todo

    @property
    def archivos(self):
        return tuple(self.archivo(p) for p in ("train", "dev", "test"))

    @property
    def modelo(self):
        """Nombre del modelo dentro de modelo/."""
        return f"{self.codigo}.json.gz"

    @property
    def informe(self):
        """Nombre del informe de evaluación (el del español es el original, evaluacion.md)."""
        return "evaluacion.md" if self.codigo == "spa" else f"evaluacion-{self.codigo}.md"


IDIOMAS = {
    i.codigo: i
    for i in (
        Idioma(
            codigo="spa",
            nombre="español",
            corpus="UD_Spanish-AnCora",
            prefijo="es_ancora",
            version="r2.19",
            commit="bdb41b5f95db8e0a64217fcb8d15cd3ad38c34db",
            licencia="CC BY 4.0",
            url_licencia="https://creativecommons.org/licenses/by/4.0/",
            cita="Taulé, Martí y Recasens, «AnCora: Multilevel Annotated Corpora for Catalan and Spanish», LREC 2008",
            lexico="es",
            cliticos_verbales=True,
        ),
        Idioma(
            codigo="eng",
            nombre="inglés",
            corpus="UD_English-EWT",
            prefijo="en_ewt",
            version="r2.19",
            commit="6b021622f3ab7902730f313fa5955a8b8cdd52b8",
            licencia="CC BY-SA 4.0",
            url_licencia="https://creativecommons.org/licenses/by-sa/4.0/",
            cita="Silveira et al., «A Gold Standard Dependency Corpus for English», LREC 2014 (English Web Treebank)",
            lexico="en",
            sufijos_apostrofo=("n't", "'s", "'m", "'ll", "'re", "'ve", "'d"),
            separar_guiones=True,
            extra=(
                Treebank(
                    corpus="UD_English-LittlePrince",
                    prefijo="en_littleprince",
                    version="r2.19",
                    commit="a1936378cd57c9cda6cb57da938b164760a42529",
                    licencia="CC BY-SA 4.0",
                    url_licencia="https://creativecommons.org/licenses/by-sa/4.0/",
                    cita="Levin, Zhang, Palakapilly, Sun y Zhang, UD_English-LittlePrince (Carnegie Mellon University, UD 2.17)",
                    obra="*The Little Prince* (500 oraciones de la traducción inglesa)",
                ),
            ),
        ),
        Idioma(
            codigo="fra",
            nombre="francés",
            corpus="UD_French-GSD",
            prefijo="fr_gsd",
            version="r2.19",
            commit="8759a998981de2e5e144d92c4fcdcee143ce99b2",
            licencia="CC BY-SA 4.0",
            url_licencia="https://creativecommons.org/licenses/by-sa/4.0/",
            cita="Guillaume, de Marneffe y Perrier, «Conversion et améliorations de corpus du français annotés en Universal Dependencies», TAL 60(2), 2019",
            elisiones=("jusqu'", "lorsqu'", "puisqu'", "quoiqu'", "qu'", "l'", "d'", "s'", "n'", "c'", "j'", "m'", "t'"),
            no_elidir=("aujourd'hui", "quelqu'un", "quelqu'une", "presqu'île", "prud'homme", "prud'hommes"),
            # el pronombre de la inversión va aparte, como en el corpus: «dit-il», «a-t-il», «est-ce»
            pronombres_guion=("-t-il", "-t-elle", "-t-on", "-t-ils", "-t-elles", "-je", "-tu", "-il", "-elle",
                              "-on", "-nous", "-vous", "-ils", "-elles", "-ce", "-moi", "-toi", "-le", "-la",
                              "-les", "-lui", "-leur", "-y", "-en"),
            no_partir_guion=("rendez-vous", "shangri-la"),
        ),
        Idioma(
            codigo="por",
            nombre="portugués",
            corpus="UD_Portuguese-Bosque",
            prefijo="pt_bosque",
            version="r2.19",
            commit="53bb7584bec8f6b83a27eaefe0656690df9d7773",
            licencia="CC BY-SA 4.0",
            url_licencia="https://creativecommons.org/licenses/by-sa/4.0/",
            cita="Afonso, Bick, Haber y Santos, «Floresta sintá(c)tica: a treebank for Portuguese», LREC 2002 (Bosque, convertido a UD por Rademaker et al.)",
            extra=(
                Treebank(
                    corpus="UD_Portuguese-Alienista",
                    prefijo="pt_alienista",
                    version="r2.19",
                    commit="8388922903c0e5d363335d42bb6e4f570f53f228",
                    licencia="CC BY-SA 4.0",
                    url_licencia="https://creativecommons.org/licenses/by-sa/4.0/",
                    cita="Duran, Sydio, Lopes y Pardo, «Córpus Alienista: uma obra machadiana anotada com Universal Dependencies», ELC 2026",
                    obra="*O alienista*, Machado de Assis (1882)",
                    partes=("train", "test"),
                    entrenar=True,
                    convenciones="porttinari",
                ),
                Treebank(
                    corpus="UD_Portuguese-PPrincipe",
                    prefijo="pt_pprincipe",
                    version="r2.19",
                    commit="6241ecb23b58c5094f3f285df95fa590f1442cbd",
                    licencia="CC BY-SA 4.0",
                    url_licencia="https://creativecommons.org/licenses/by-sa/4.0/",
                    cita="Duran, Lopes, Nunes y Pardo, «Do pequeno Asteróide B-612 ao universo: a anotação de O Pequeno Príncipe segundo o modelo Universal Dependencies», STIL 2026",
                    obra="*O pequeno príncipe* (traducción brasileña, entera)",
                    convenciones="porttinari",
                ),
            ),
        ),
        Idioma(
            codigo="deu",
            nombre="alemán",
            corpus="UD_German-GSD",
            prefijo="de_gsd",
            version="r2.19",
            commit="81d8c3612a88f5867fd089e9c0a5466ef230078b",
            licencia="CC BY-SA 4.0",
            url_licencia="https://creativecommons.org/licenses/by-sa/4.0/",
            cita="McDonald et al., «Universal Dependency Annotation for Multilingual Parsing», ACL 2013 (Google Universal Dependency Treebank)",
            separar_guiones=True,
        ),
    )
}

PREDETERMINADO = "spa"


def idioma(codigo=PREDETERMINADO):
    """El Idioma de un código ISO 639-3; ValueError si no está."""
    try:
        return IDIOMAS[codigo]
    except KeyError:
        raise ValueError(f"idioma desconocido: {codigo!r} (hay {', '.join(IDIOMAS)})") from None
