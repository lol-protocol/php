"""Perceptrón promediado para etiquetar palabras, de izquierda a derecha.

Es el método de Collins (2002), en la forma que popularizó Matthew Honnibal («A good
part-of-speech tagger in about 200 lines of Python», 2013): cada palabra se describe con
rasgos (la palabra, sus sufijos, las etiquetas ya puestas a su izquierda, las palabras
vecinas…), cada rasgo da un peso a cada etiqueta, y gana la etiqueta con más puntos. Al
entrenar, cuando se equivoca, sube los pesos de la etiqueta correcta y baja los de la que
eligió; al final se usa el promedio de los pesos de todas las vueltas, que generaliza mejor.

Además guarda un diccionario de las palabras frecuentes que en el corpus tienen casi
siempre la misma etiqueta («de», «la», «que» como SCONJ no, porque varía): esas no pasan
por el modelo.

Solo biblioteca estándar; el entrenamiento es determinista (barajado con semilla fija) y los
pesos finales se guardan como enteros (milésimas), así que etiquetar da lo mismo en cualquier
máquina.
"""
import random
from collections import defaultdict

INICIO = ("-INICIO-", "-INICIO2-")
FIN = ("-FIN-", "-FIN2-")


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
    def __init__(self):
        self.pesos = {}          # rasgo -> {etiqueta: peso}
        self.etiquetas = []
        self.diccionario = {}    # palabra normalizada -> etiqueta segura
        # solo al entrenar
        self._totales = defaultdict(float)
        self._marcas = defaultdict(int)
        self._instancia = 0

    # ---- rasgos ----
    @staticmethod
    def rasgos(i, palabra, contexto, ant, ant2, originales):
        """Rasgos de la palabra i. `contexto` lleva dos marcas de inicio y dos de fin."""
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
        r.add("forma+pos " + forma_grafica(orig) + ("|ini" if i == len(INICIO) else "|med"))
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

    def etiquetar(self, palabras, restricciones=None):
        """Lista de (etiqueta, origen) para una oración ya tokenizada.

        `restricciones[i]`, si existe, es el conjunto de etiquetas posibles de la palabra i
        (por ejemplo, del léxico de colores); el modelo elige la mejor dentro de él.
        """
        restricciones = restricciones or {}
        ant, ant2 = INICIO
        norm = [normalizar(p) for p in palabras]
        contexto = list(INICIO) + norm + list(FIN)
        originales = list(INICIO) + list(palabras) + list(FIN)
        salida = []
        for i, palabra in enumerate(norm):
            permitidas = restricciones.get(i)
            etiqueta = self.diccionario.get(palabra)
            if etiqueta is not None and (not permitidas or etiqueta in permitidas):
                origen = "diccionario"
            else:
                puntos = self.puntuar(self.rasgos(i, palabra, contexto, ant, ant2, originales))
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

    def _hacer_diccionario(self, oraciones, frecuencia_minima=20, pureza=0.97):
        cuentas = defaultdict(lambda: defaultdict(int))
        for palabras, etiquetas in oraciones:
            for p, e in zip(palabras, etiquetas):
                cuentas[normalizar(p)][e] += 1
        self.etiquetas = sorted({e for _, es in oraciones for e in es})
        for palabra, por_etiqueta in cuentas.items():
            etiqueta, veces = max(por_etiqueta.items(), key=lambda x: (x[1], x[0]))
            total = sum(por_etiqueta.values())
            if total >= frecuencia_minima and veces / total >= pureza:
                self.diccionario[palabra] = etiqueta

    def entrenar(self, oraciones, vueltas=5, semilla=1, al_terminar_vuelta=None):
        """`oraciones` es una lista de (palabras, etiquetas)."""
        self._hacer_diccionario(oraciones)
        oraciones = list(oraciones)
        azar = random.Random(semilla)
        for vuelta in range(vueltas):
            aciertos = total = 0
            for palabras, etiquetas in oraciones:
                ant, ant2 = INICIO
                norm = [normalizar(p) for p in palabras]
                contexto = list(INICIO) + norm + list(FIN)
                originales = list(INICIO) + list(palabras) + list(FIN)
                for i, palabra in enumerate(norm):
                    adivinada = self.diccionario.get(palabra)
                    if adivinada is None:
                        rasgos = self.rasgos(i, palabra, contexto, ant, ant2, originales)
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
        return {
            "etiquetas": self.etiquetas,
            "diccionario": dict(sorted(self.diccionario.items())),
            "pesos": {r: dict(sorted(p.items())) for r, p in sorted(self.pesos.items())},
        }

    @classmethod
    def de_dict(cls, datos):
        p = cls()
        p.etiquetas = list(datos["etiquetas"])
        p.diccionario = dict(datos["diccionario"])
        p.pesos = {r: dict(v) for r, v in datos["pesos"].items()}
        return p
