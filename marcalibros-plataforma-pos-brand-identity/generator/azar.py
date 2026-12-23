"""El azar del generador, siempre el mismo."""
import random


def rng(*claves):
    """Generador determinista: el mismo marcalibro sale igual en cada ejecución."""
    return random.Random("-".join(str(c) for c in claves))
