"""El manifiesto.tsv: columnas, lectura (para conservar las descripciones que alguien escribió) y escritura."""
import csv

COLUMNAS = ['archivo', 'descripcion', 'lineas', 'lineas_codigo', 'lenguaje', 'version', 'calidad',
            'comentarios', 'datos_en_duro', 'emojis', 'pruebas', 'marcas']


def leer(ruta):
    """{archivo: fila} de un manifiesto existente; {} si no existe."""
    try:
        with open(ruta, encoding='utf-8', newline='') as f:
            return {fila['archivo']: fila for fila in csv.DictReader(f, delimiter='\t')}
    except OSError:
        return {}


def escribir(ruta, filas):
    with open(ruta, 'w', encoding='utf-8', newline='') as f:
        w = csv.DictWriter(f, COLUMNAS, delimiter='\t', lineterminator='\n', quoting=csv.QUOTE_MINIMAL)
        w.writeheader()
        w.writerows(filas)


def como_texto(filas):
    """El archivo tal como quedaría en disco, para compararlo sin escribirlo."""
    import io
    salida = io.StringIO()
    w = csv.DictWriter(salida, COLUMNAS, delimiter='\t', lineterminator='\n', quoting=csv.QUOTE_MINIMAL)
    w.writeheader()
    w.writerows(filas)
    return salida.getvalue()
