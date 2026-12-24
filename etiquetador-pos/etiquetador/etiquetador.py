"""El etiquetador completo: tokenizador, modelo y léxico de colores juntos."""
import gzip
import json
from dataclasses import dataclass, field
from pathlib import Path

from . import lexico as lexico_colores
from .idiomas import IDIOMAS, idioma as buscar_idioma
from .perceptron import Perceptron
from .tokenizar import Tokenizador

CARPETA = Path(__file__).resolve().parents[1]
MODELO = CARPETA / "modelo" / "spa.json.gz"


def ruta_modelo_de(codigo):
    """Dónde está el modelo de un idioma (código ISO 639-3)."""
    return CARPETA / "modelo" / buscar_idioma(codigo).modelo

# Las 17 categorías de Universal Dependencies (https://universaldependencies.org/u/pos/).
UPOS = (
    "ADJ", "ADP", "ADV", "AUX", "CCONJ", "DET", "INTJ", "NOUN", "NUM",
    "PART", "PRON", "PROPN", "PUNCT", "SCONJ", "SYM", "VERB", "X",
)


@dataclass
class Palabra:
    forma: str
    upos: str
    # de dónde salió la etiqueta: "modelo", "diccionario" (palabra frecuente con una sola
    # etiqueta en el corpus) o "lexico-colores" (el modelo eligió entre las que permite el léxico)
    origen: str


@dataclass
class Token:
    texto: str
    inicio: int
    fin: int
    espacio_despues: bool
    palabras: list = field(default_factory=list)


class Etiquetador:
    def __init__(self, modelo, tokenizador, lexico=None, metadatos=None):
        self.modelo = modelo
        self.tokenizador = tokenizador
        self.lexico = lexico or {}
        self.metadatos = metadatos or {}

    @classmethod
    def cargar(cls, ruta_modelo=None, ruta_lexico=lexico_colores.RUTA, usar_lexico=True, idioma=None):
        """Carga el modelo de `idioma` (ISO 639-3; español si falta) o el de `ruta_modelo`."""
        if ruta_modelo is None:
            ruta_modelo = ruta_modelo_de(idioma) if idioma else MODELO
        with gzip.open(ruta_modelo, "rt", encoding="utf-8") as f:
            datos = json.load(f)
        reglas = IDIOMAS.get(datos.get("metadatos", {}).get("idioma", "spa"))
        if reglas is None or reglas.codigo == "spa":
            tokenizador = Tokenizador(datos["contracciones"], datos["verbos"])
        else:
            tokenizador = Tokenizador(datos["contracciones"], datos["verbos"], reglas, datos.get("abreviaturas", ()))
        lexico = {}
        if usar_lexico and reglas is not None and reglas.lexico:
            lexico = lexico_colores.cargar(ruta_lexico, reglas.lexico)
        return cls(Perceptron.de_dict(datos["perceptron"]), tokenizador, lexico, datos.get("metadatos"))

    def sin_lexico(self):
        """El mismo etiquetador sin el léxico de colores. Comparte el modelo y el tokenizador (no los copia):
        así la API no carga dos veces el mismo modelo cuando le piden «lexico»: false."""
        if not self.lexico:
            return self
        return type(self)(self.modelo, self.tokenizador, {}, self.metadatos)

    def etiquetar_palabras(self, palabras):
        """Etiquetas (upos, origen) de una oración ya partida en palabras sintácticas."""
        restricciones = {i: self.lexico[p] for i, p in enumerate(palabras) if p in self.lexico}
        return self.modelo.etiquetar(palabras, restricciones)

    def oraciones(self, texto):
        """Lista de oraciones; cada una, una lista de Token con sus palabras etiquetadas."""
        salida = []
        for oracion in self.tokenizador.oraciones(texto):
            tokens = []
            palabras = []
            for forma, inicio, fin, espacio in oracion:
                partes = self.tokenizador.partir(forma)
                tokens.append(Token(forma, inicio, fin, espacio))
                palabras.extend((len(tokens) - 1, p) for p in partes)
            etiquetas = self.etiquetar_palabras([p for _, p in palabras])
            for (indice, forma), (upos, origen) in zip(palabras, etiquetas):
                tokens[indice].palabras.append(Palabra(forma, upos, origen))
            salida.append(tokens)
        return salida

    def etiquetar(self, texto):
        """Todos los tokens del texto, sin separar oraciones."""
        return [t for oracion in self.oraciones(texto) for t in oracion]


def a_json(oraciones):
    """Estructura serializable: [{"texto", "inicio", "fin", "palabras": [{forma, upos, origen}]}]."""
    return [
        [
            {
                "texto": t.texto,
                "inicio": t.inicio,
                "fin": t.fin,
                "palabras": [{"forma": p.forma, "upos": p.upos, "origen": p.origen} for p in t.palabras],
            }
            for t in oracion
        ]
        for oracion in oraciones
    ]


def a_conllu(oraciones, texto_original):
    """CoNLL-U con las columnas que el etiquetador llena (ID, FORM, UPOS y MISC)."""
    lineas = []
    for n, oracion in enumerate(oraciones, 1):
        if not oracion:
            continue
        lineas.append(f"# sent_id = {n}")
        lineas.append("# text = " + texto_original[oracion[0].inicio:oracion[-1].fin].replace("\n", " "))
        ident = 1
        for t in oracion:
            misc = "_" if t.espacio_despues else "SpaceAfter=No"
            if len(t.palabras) > 1:
                lineas.append(f"{ident}-{ident + len(t.palabras) - 1}\t{t.texto}\t_\t_\t_\t_\t_\t_\t_\t{misc}")
                misc_palabra = "_"
            else:
                misc_palabra = misc
            for p in t.palabras:
                campos = [f"Origen={p.origen}"] + ([] if misc_palabra == "_" else [misc_palabra])
                m = "|".join(sorted(campos))
                lineas.append(f"{ident}\t{p.forma}\t_\t{p.upos}\t_\t_\t_\t_\t_\t{m}")
                ident += 1
        lineas.append("")
    return "\n".join(lineas) + ("\n" if lineas else "")
