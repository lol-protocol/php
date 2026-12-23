"""Perceptrón promediado para etiquetar palabras, de izquierda a derecha.

Es el método de Collins (2002), en la forma que popularizó Matthew Honnibal («A good
part-of-speech tagger in about 200 lines of Python», 2013): cada palabra se describe con
rasgos (la palabra, sus sufijos, las etiquetas ya puestas a su izquierda, las palabras
vecinas…), cada rasgo da un peso a cada etiqueta, y gana la etiqueta con más puntos. Al
entrenar, cuando se equivoca, sube los pesos de la etiqueta correcta y baja los de la que
eligió; al final se usa el promedio de los pesos de todas las vueltas, que generaliza mejor.

Además guarda un diccionario de las palabras frecuentes que en el corpus tienen casi
siempre la misma etiqueta («de», «el»; «que» no, porque varía): esas no pasan
por el modelo.

Los rasgos ampliados (`RASGOS_AMPLIADOS`, los usa el modelo de español) suman cinco cosas
que hacen falta fuera de la prensa: los signos que el corpus no trae («, —, ....) son
PUNCT; la primera palabra después de un signo de apertura («, ¿, —) cuenta como inicio de
oración para la mayúscula; una palabra desconocida con tilde se mira sin ella si así sí se
conoce (la ortografía antigua: «á», «fué»); las palabras con muchos casos de otra etiqueta
(«la» artículo y pronombre) no van al diccionario; y cada palabra trae su «clase», las
etiquetas que tuvo en el corpus (y la de la palabra siguiente), con formas que el corpus
no trae añadidas aparte (las de segunda persona, ver segunda_persona.py). Un modelo
guardado sin ellos se comporta como antes.

Solo biblioteca estándar; el entrenamiento es determinista (barajado con semilla fija) y los
pesos finales se guardan como enteros (milésimas), así que etiquetar da lo mismo en cualquier
máquina.
"""
import random
import unicodedata
from collections import Counter, defaultdict

INICIO = ("-INICIO-", "-INICIO2-")
FIN = ("-FIN-", "-FIN2-")

RASGOS_AMPLIADOS = ("antigua", "clases", "diccionario-estricto", "inicio", "puntuacion")
# una palabra entra en las clases si aparece al menos estas veces; con menos, al entrenar se
# parecería demasiado a una palabra desconocida con su etiqueta escrita al lado
CLASE_FRECUENCIA_MINIMA = 3
CLASE_PROPORCION_MINIMA = 0.1
# «diccionario-estricto»: fuera del diccionario las formas con al menos estos casos de otra etiqueta
DICCIONARIO_OTRA_ETIQUETA = 50
SIN_TILDE = str.maketrans("áéíóú", "aeiou")


def es_puntuacion(palabra):
    """Solo signos de puntuación Unicode («, —, ....).

    Se usa con palabras que el corpus no trae: «%» también es un signo de puntuación para
    Unicode, pero AnCora lo trae como SYM y esa etiqueta manda.
    """
    return bool(palabra) and all(unicodedata.category(c).startswith("P") for c in palabra)


def normalizar(palabra):
    """Forma con que la palabra entra a los rasgos: minúscula y los números agrupados."""
    if palabra.isdigit():
        return "!AÑO" if len(palabra) == 4 else "!DIGITOS"
    if palabra[:1].isdigit():
        return "!NUMERO"
    return palabra.lower()


def forma_grafica(palabra):
    """Resumen de la forma: «Xx» capitalizada, «XX» mayúsculas, «x-x» con guion…"""
    if palabra.isupper() and len(palabra) > 1:
        return "XX"
    if palabra[:1].isupper():
        return "Xx"
    if "-" in palabra:
        return "x-x"
    if any(c.isdigit() for c in palabra):
        return "d"
    if not any(c.isalpha() for c in palabra):
        return "."
    return "x"


class Perceptron:
    def __init__(self, ampliados=()):
        self.ampliados = tuple(sorted(ampliados))   # nombres de RASGOS_AMPLIADOS en uso
        desconocidos = set(self.ampliados) - set(RASGOS_AMPLIADOS)
        if desconocidos:
            raise ValueError(f"rasgos desconocidos: {sorted(desconocidos)}")
        self.pesos = {}          # rasgo -> {etiqueta: peso}
        self.etiquetas = []
        self.diccionario = {}    # palabra normalizada -> etiqueta segura
        self.clases = {}         # palabra normalizada -> etiquetas que tuvo, «ADJ+NOUN»
        self.vocabulario = set() # palabras normalizadas del corpus (solo con rasgos ampliados)
        # solo al entrenar
        self._totales = defaultdict(float)
        self._marcas = defaultdict(int)
        self._instancia = 0

    # ---- rasgos ----
    def preparar(self, palabras):
        """(formas normalizadas, si cada palabra cuenta como inicio de oración)."""
        norm = [normalizar(p) for p in palabras]
        if "antigua" in self.ampliados:
            norm = [self._sin_tilde(p) for p in norm]
        if "inicio" in self.ampliados:
            inicio, visto = [], False
            for p in palabras:
                inicio.append(not visto)
                visto = visto or not es_puntuacion(p)
        else:
            inicio = [i == 0 for i in range(len(palabras))]
        return norm, inicio

    def _con_marcas(self, palabras):
        """Lo de `preparar`, más las formas normalizadas y las originales con las marcas de inicio y fin."""
        norm, inicio = self.preparar(palabras)
        return norm, inicio, [*INICIO, *norm, *FIN], [*INICIO, *palabras, *FIN]

    def _sin_tilde(self, palabra):
        if palabra in self.vocabulario:
            return palabra
        sin = palabra.translate(SIN_TILDE)
        return sin if sin in self.vocabulario else palabra

    def rasgos(self, i, palabra, contexto, ant, ant2, originales, inicio=None):
        """Rasgos de la palabra i. `contexto` lleva dos marcas de inicio y dos de fin."""
        es_inicio = inicio[i] if inicio is not None else i == 0
        i += len(INICIO)
        r = {"sesgo"}
        sig = contexto[i + 1]
        prev = contexto[i - 1]
        orig = originales[i]
        r.add("p " + palabra)
        r.add("suf3 " + palabra[-3:])
        r.add("suf2 " + palabra[-2:])
        r.add("suf1 " + palabra[-1:])
        r.add("suf4 " + palabra[-4:])
        r.add("pre1 " + palabra[:1])
        r.add("pre2 " + palabra[:2])
        r.add("forma " + forma_grafica(orig))
        r.add("forma+pos " + forma_grafica(orig) + ("|ini" if es_inicio else "|med"))
        r.add("e-1 " + ant)
        r.add("e-2 " + ant2)
        r.add("e-1 e-2 " + ant + " " + ant2)
        r.add("e-1 p " + ant + " " + palabra)
        r.add("p-1 " + prev)
        r.add("suf3-1 " + prev[-3:])
        r.add("p-2 " + contexto[i - 2])
        r.add("p+1 " + sig)
        r.add("suf3+1 " + sig[-3:])
        r.add("p+2 " + contexto[i + 2])
        r.add("p-1 p " + prev + " " + palabra)
        r.add("p p+1 " + palabra + " " + sig)
        if "clases" in self.ampliados:
            clase, clase_sig = self.clases.get(palabra, "?"), self.clases.get(sig, "?")
            r.add("c " + clase)
            r.add("c+1 " + clase_sig)
            r.add("c c+1 " + clase + " " + clase_sig)
            r.add("e-1 c " + ant + " " + clase)
            if forma_grafica(orig) == "Xx":
                r.add("Xx c " + clase + ("|ini" if es_inicio else "|med"))
        return r

    def puntuar(self, rasgos):
        puntos = defaultdict(int)
        for rasgo in rasgos:
            pesos = self.pesos.get(rasgo)
            if not pesos:
                continue
            for etiqueta, peso in pesos.items():
                puntos[etiqueta] += peso
        return puntos

    def mejor(self, puntos, permitidas=None):
        candidatas = permitidas if permitidas else self.etiquetas
        # desempate estable: por puntos y luego alfabético
        return max(candidatas, key=lambda e: (puntos.get(e, 0), e))

    def fija(self, palabra, original):
        """Etiqueta que no pasa por el modelo: la del diccionario o PUNCT para signos nuevos."""
        etiqueta = self.diccionario.get(palabra)
        if (etiqueta is None and "puntuacion" in self.ampliados
                and palabra not in self.vocabulario and es_puntuacion(original)):
            etiqueta = "PUNCT"
        return etiqueta

    def etiquetar(self, palabras, restricciones=None):
        """Lista de (etiqueta, origen) para una oración ya tokenizada.

        `restricciones[i]`, si existe, es el conjunto de etiquetas posibles de la palabra i
        (por ejemplo, del léxico de colores); el modelo elige la mejor dentro de él.
        """
        restricciones = restricciones or {}
        ant, ant2 = INICIO
        norm, inicio, contexto, originales = self._con_marcas(palabras)
        salida = []
        for i, palabra in enumerate(norm):
            permitidas = restricciones.get(i)
            etiqueta = self.fija(palabra, palabras[i])
            if etiqueta is not None and (not permitidas or etiqueta in permitidas):
                origen = "diccionario"
            else:
                puntos = self.puntuar(self.rasgos(i, palabra, contexto, ant, ant2, originales, inicio))
                etiqueta = self.mejor(puntos, permitidas)
                origen = "lexico-colores" if permitidas else "modelo"
            salida.append((etiqueta, origen))
            ant2, ant = ant, etiqueta
        return salida

    # ---- entrenamiento ----
    def _actualizar(self, verdad, adivinada, rasgos):
        self._instancia += 1
        if verdad == adivinada:
            return
        for rasgo in rasgos:
            pesos = self.pesos.setdefault(rasgo, {})
            for etiqueta, delta in ((verdad, 1.0), (adivinada, -1.0)):
                clave = (rasgo, etiqueta)
                actual = pesos.get(etiqueta, 0.0)
                self._totales[clave] += (self._instancia - self._marcas[clave]) * actual
                self._marcas[clave] = self._instancia
                pesos[etiqueta] = actual + delta

    def _promediar(self):
        for rasgo, pesos in self.pesos.items():
            nuevos = {}
            for etiqueta, peso in pesos.items():
                clave = (rasgo, etiqueta)
                total = self._totales[clave] + (self._instancia - self._marcas[clave]) * peso
                # en milésimas y enteros: así la suma de pesos al etiquetar es exacta y no
                # depende del orden en que se recorren los rasgos (ni de la versión de Python)
                promedio = round(total * 1000 / self._instancia)
                if promedio:
                    nuevos[etiqueta] = promedio
            self.pesos[rasgo] = nuevos
        self.pesos = {r: p for r, p in self.pesos.items() if p}
        self._totales, self._marcas = defaultdict(float), defaultdict(int)

    def _hacer_diccionario(self, oraciones, frecuencia_minima=20, pureza=0.97, clases_extra=None):
        cuentas = defaultdict(Counter)
        for palabras, etiquetas in oraciones:
            for p, e in zip(palabras, etiquetas):
                cuentas[normalizar(p)][e] += 1
        self.etiquetas = sorted({e for _, es in oraciones for e in es})
        estricto = "diccionario-estricto" in self.ampliados
        for palabra, por_etiqueta in cuentas.items():
            etiqueta, veces = max(por_etiqueta.items(), key=lambda x: (x[1], x[0]))
            total = sum(por_etiqueta.values())
            if total >= frecuencia_minima and veces / total >= pureza:
                if estricto and total - veces >= DICCIONARIO_OTRA_ETIQUETA:
                    # tampoco lleva clase: con el corte de CLASE_PROPORCION_MINIMA, «la» sería
                    # solo DET y la clase escondería la ambigüedad que la saca del diccionario
                    continue
                self.diccionario[palabra] = etiqueta
            if "clases" in self.ampliados and total >= CLASE_FRECUENCIA_MINIMA:
                self.clases[palabra] = "+".join(
                    sorted(e for e, n in por_etiqueta.items() if n / total >= CLASE_PROPORCION_MINIMA))
        if self.ampliados:
            self.vocabulario = set(cuentas)
        if "clases" in self.ampliados and clases_extra:
            for palabra, clase in clases_extra.items():
                if palabra not in self.clases:
                    self.clases[palabra] = clase
                    self.vocabulario.add(palabra)

    def entrenar(self, oraciones, vueltas=5, semilla=1, al_terminar_vuelta=None, clases_extra=None):
        """`oraciones` es una lista de (palabras, etiquetas).

        `clases_extra` (palabra normalizada -> clase) suma a las clases formas que el corpus
        no trae o trae menos de CLASE_FRECUENCIA_MINIMA veces; solo con el rasgo «clases».
        """
        self._hacer_diccionario(oraciones, clases_extra=clases_extra)
        oraciones = list(oraciones)
        azar = random.Random(semilla)
        for vuelta in range(vueltas):
            aciertos = total = 0
            for palabras, etiquetas in oraciones:
                ant, ant2 = INICIO
                norm, inicio, contexto, originales = self._con_marcas(palabras)
                for i, palabra in enumerate(norm):
                    adivinada = self.fija(palabra, palabras[i])
                    if adivinada is None:
                        rasgos = self.rasgos(i, palabra, contexto, ant, ant2, originales, inicio)
                        adivinada = self.mejor(self.puntuar(rasgos))
                        self._actualizar(etiquetas[i], adivinada, rasgos)
                    ant2, ant = ant, adivinada
                    aciertos += adivinada == etiquetas[i]
                    total += 1
            azar.shuffle(oraciones)
            if al_terminar_vuelta:
                al_terminar_vuelta(vuelta + 1, aciertos / total)
        self._promediar()

    # ---- guardar y cargar ----
    def a_dict(self):
        datos = {
            "etiquetas": self.etiquetas,
            "diccionario": dict(sorted(self.diccionario.items())),
            "pesos": {r: dict(sorted(p.items())) for r, p in sorted(self.pesos.items())},
        }
        if self.ampliados:  # sin rasgos ampliados el modelo se guarda igual que antes
            datos["ampliados"] = list(self.ampliados)
            datos["vocabulario"] = sorted(self.vocabulario)
            if self.clases:
                datos["clases"] = dict(sorted(self.clases.items()))
        return datos

    @classmethod
    def de_dict(cls, datos):
        p = cls(datos.get("ampliados", ()))
        p.etiquetas = list(datos["etiquetas"])
        p.diccionario = dict(datos["diccionario"])
        p.pesos = {r: dict(v) for r, v in datos["pesos"].items()}
        p.vocabulario = set(datos.get("vocabulario", ()))
        p.clases = dict(datos.get("clases", {}))
        return p
