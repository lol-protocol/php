"""Los datos del catálogo: la paleta, las 27 categorías con sus motivos y las escenas de los paisajes."""
import motivos

PALETA = {
    "tinta": "#1E2A38",
    "papel": "#F4EEE1",
    "ocre": "#C98B3A",
    "verde": "#3E5C4A",
    "niebla": "#7A9CB0",
}
RGB = {k: tuple(int(v[i:i + 2], 16) for i in (1, 3, 5)) for k, v in PALETA.items()}

MOVIMIENTO, TIPO_TEXTO = "movimiento literario", "tipo de texto"

CATEGORIAS = [
    # Movimientos literarios: los autores se guardan solo como metadato de inspiración.
    {"slug": "romanticismo", "nombre": "Romanticismo", "familia": MOVIMIENTO,
     "motivos": list(motivos.romanticismo.MOTIVOS),
     "autores": ["Lord Byron", "John Keats", "Gustavo Adolfo Bécquer"]},
    {"slug": "realismo", "nombre": "Realismo", "familia": MOVIMIENTO,
     "motivos": list(motivos.realismo.MOTIVOS),
     "autores": ["Gustave Flaubert", "Honoré de Balzac", "Benito Pérez Galdós"]},
    {"slug": "naturalismo", "nombre": "Naturalismo", "familia": MOVIMIENTO,
     "motivos": list(motivos.naturalismo.MOTIVOS),
     "autores": ["Émile Zola", "Guy de Maupassant", "Horacio Quiroga"]},
    # El slug "modernismo" se conserva para que los enlaces de antes sigan sirviendo.
    {"slug": "modernismo", "nombre": "Modernismo hispanoamericano", "familia": MOVIMIENTO,
     "motivos": list(motivos.modernismo.MOTIVOS),
     "autores": ["Rubén Darío", "José Martí", "Leopoldo Lugones"]},
    {"slug": "modernismo-anglosajon", "nombre": "Modernismo anglosajón", "familia": MOVIMIENTO,
     "motivos": list(motivos.modernismo_anglosajon.MOTIVOS),
     "autores": ["Virginia Woolf", "James Joyce", "T. S. Eliot"]},
    {"slug": "vanguardias", "nombre": "Vanguardias", "familia": MOVIMIENTO,
     "motivos": list(motivos.vanguardias.MOTIVOS),
     "autores": ["Guillaume Apollinaire", "Vicente Huidobro", "Tristan Tzara"]},
    {"slug": "gotico", "nombre": "Gótico", "familia": MOVIMIENTO,
     "motivos": list(motivos.gotico.MOTIVOS),
     "autores": ["Mary Shelley", "Edgar Allan Poe", "Bram Stoker"]},
    {"slug": "barroco", "nombre": "Barroco", "familia": MOVIMIENTO,
     "motivos": list(motivos.barroco.MOTIVOS),
     "autores": ["Luis de Góngora", "Francisco de Quevedo", "Pedro Calderón de la Barca"]},
    {"slug": "clasicismo", "nombre": "Clasicismo", "familia": MOVIMIENTO,
     "motivos": list(motivos.clasicismo.MOTIVOS),
     "autores": ["Jean Racine", "Molière", "Pierre Corneille"]},
    {"slug": "simbolismo", "nombre": "Simbolismo", "familia": MOVIMIENTO,
     "motivos": list(motivos.simbolismo.MOTIVOS),
     "autores": ["Stéphane Mallarmé", "Paul Verlaine", "Arthur Rimbaud"]},
    {"slug": "realismo-magico", "nombre": "Realismo mágico", "familia": MOVIMIENTO,
     "motivos": list(motivos.realismo_magico.MOTIVOS),
     "autores": ["Gabriel García Márquez", "Juan Rulfo", "Alejo Carpentier"]},
    # Tipos de texto: no llevan autores, solo el motivo que evoca ese tipo de escrito.
    {"slug": "manuales", "nombre": "Manuales", "familia": TIPO_TEXTO,
     "motivos": list(motivos.manuales.MOTIVOS)},
    {"slug": "libros-sagrados", "nombre": "Libros sagrados", "familia": TIPO_TEXTO,
     "motivos": list(motivos.libros_sagrados.MOTIVOS)},
    {"slug": "leyes", "nombre": "Leyes y reglamentos", "familia": TIPO_TEXTO,
     "motivos": list(motivos.leyes.MOTIVOS)},
    {"slug": "cartas", "nombre": "Cartas y epistolares", "familia": TIPO_TEXTO,
     "motivos": list(motivos.cartas.MOTIVOS)},
    {"slug": "diarios", "nombre": "Diarios y memorias", "familia": TIPO_TEXTO,
     "motivos": list(motivos.diarios.MOTIVOS)},
    {"slug": "ciencia", "nombre": "Tratados científicos", "familia": TIPO_TEXTO,
     "motivos": list(motivos.ciencia.MOTIVOS)},
    {"slug": "cocina", "nombre": "Recetas y cocina", "familia": TIPO_TEXTO,
     "motivos": list(motivos.cocina.MOTIVOS)},
    {"slug": "filosofia", "nombre": "Filosofía y ensayo", "familia": TIPO_TEXTO,
     "motivos": list(motivos.filosofia.MOTIVOS)},
    {"slug": "teatro", "nombre": "Teatro", "familia": TIPO_TEXTO,
     "motivos": list(motivos.teatro.MOTIVOS)},
    {"slug": "viajes", "nombre": "Viajes y crónicas", "familia": TIPO_TEXTO,
     "motivos": list(motivos.viajes.MOTIVOS)},
    {"slug": "cuentos", "nombre": "Cuentos y leyendas", "familia": TIPO_TEXTO,
     "motivos": list(motivos.cuentos.MOTIVOS)},
    {"slug": "poesia", "nombre": "Poesía", "familia": TIPO_TEXTO,
     "motivos": list(motivos.poesia.MOTIVOS)},
    {"slug": "historia", "nombre": "Historia", "familia": TIPO_TEXTO,
     "motivos": list(motivos.historia.MOTIVOS)},
    {"slug": "periodismo", "nombre": "Periodismo", "familia": TIPO_TEXTO,
     "motivos": list(motivos.periodismo.MOTIVOS)},
    {"slug": "diccionarios", "nombre": "Diccionarios y enciclopedias", "familia": TIPO_TEXTO,
     "motivos": list(motivos.diccionarios.MOTIVOS)},
    {"slug": "discursos", "nombre": "Discursos", "familia": TIPO_TEXTO,
     "motivos": list(motivos.discursos.MOTIVOS)},
]

# Motivos con sentido de lectura (texto, letra manuscrita, sellos en una esquina): no se reflejan.
SIN_ESPEJO = {"plumas", "articulos", "sobres", "rollos",
              "versos", "linea_de_tiempo", "columnas_de_periodico", "titulares", "pestanas_indice", "lupas"}

ESCENAS = [
    {"slug": "amanecer", "cielo": ("niebla", "ocre"), "sol": "papel",
     "capas": ["verde", "tinta"], "montanas": False},
    {"slug": "bosque", "cielo": ("papel", "niebla"), "sol": None,
     "capas": ["verde", "verde", "tinta"], "montanas": False},
    {"slug": "costa", "cielo": ("niebla", "papel"), "sol": "ocre",
     "capas": ["niebla", "verde", "tinta"], "montanas": False},
    {"slug": "montana", "cielo": ("tinta", "niebla"), "sol": "papel",
     "capas": ["niebla", "verde", "tinta"], "montanas": True},
]
TAMANOS_PAISAJE = [(1920, 1080), (1200, 630)]
