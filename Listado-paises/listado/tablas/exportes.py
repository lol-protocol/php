"""Exportes de la tabla para usarla desde otros proyectos: exportes/paises.json y exportes/paises.sql.

Los escribe generar_tabla.py y los comprueba con --comprobar, como las demás salidas. Cada país trae
sus datos de paises.csv, sus índices y recursos de paises_pos.csv, la prioridad y la exclusión de la
regla vigente de priorizacion.csv, y la banda de nacidos de poblacion_historica_detalle.csv.

JSON: {"paises": [...]}, con números como números, vacíos como null, las exclusiones como booleanos
y los idiomas como lista. SQL: para PostgreSQL; recrea la tabla listado_paises dentro de una
transacción, así que se puede cargar de nuevo sin dejar filas viejas. Solo biblioteca estándar.
"""
import json

from listado.niveles import lenguas_de
from listado.tablas.columnas import TIPOS


def _indice(columna):
    return columna, f"SMALLINT NOT NULL CHECK ({columna} BETWEEN 1 AND 5)"


# (columna, tipo SQL), en el orden de las columnas del exporte.
COLUMNAS = [
    ("codigo", "CHAR(2) PRIMARY KEY"), ("pais", "TEXT NOT NULL"),
    ("tipo", f"TEXT NOT NULL CHECK (tipo IN {TIPOS})"),
    ("region", "TEXT NOT NULL"), ("poblacion_millones", "NUMERIC"),
    ("poblacion_historica_acumulada", "NUMERIC"), ("nacidos_minimo_millones", "NUMERIC"),
    ("nacidos_maximo_millones", "NUMERIC"), ("idh", "NUMERIC CHECK (idh BETWEEN 0 AND 1)"),
    ("pib_per_capita_usd", "INTEGER"), ("pib_per_capita_ppa_usd", "INTEGER"),
    ("alfabetizacion_adultos", "NUMERIC"), ("usuarios_internet", "NUMERIC"),
    ("emigrantes_pct", "NUMERIC"), ("libertad_fh", "TEXT"), ("democracia_eiu", "NUMERIC"),
    ("corrupcion_cpi", "INTEGER"),
    _indice("indice_genealogia"),
    _indice("indice_operabilidad"),
    ("prioridad_genealogia", "SMALLINT NOT NULL"), ("excluido_genealogia", "BOOLEAN NOT NULL"),
    ("comentarios", "TEXT NOT NULL"), ("idiomas", "TEXT[] NOT NULL"),
    _indice("indice_lectura"),
    _indice("indice_pos"),
    _indice("indice_pos_local"),
    ("prioridad_pos", "SMALLINT NOT NULL"), ("excluido_pos", "BOOLEAN NOT NULL"),
    ("comentarios_pos", "TEXT NOT NULL"),
]
ENTEROS = {nombre for nombre, tipo in COLUMNAS if tipo.startswith(("INTEGER", "SMALLINT"))}


def _valor(dato, tipo):
    """El dato de un CSV con el tipo de su columna del exporte."""
    if tipo.startswith("BOOLEAN"):
        return dato == "si"
    if tipo.startswith(("INTEGER", "SMALLINT", "NUMERIC")):
        if dato in ("", None):
            return None
        return float(dato) if tipo.startswith("NUMERIC") else int(float(dato))
    return dato


def filas(paises, pos, final, banda):
    """Lista de dicts, uno por país, en el orden de paises (los de paises.csv)."""
    salida = []
    for f in paises:
        c = f["codigo"]
        minimo, maximo = banda.get(c, (None, None))
        datos = {**f, **pos[c], **final[c], "nacidos_minimo_millones": minimo, "nacidos_maximo_millones": maximo,
                 "libertad_fh": f["libertad_fh"] or None, "idiomas": lenguas_de(pos[c])}
        salida.append({columna: _valor(datos[columna], tipo) for columna, tipo in COLUMNAS})
    return salida


def json_texto(lista):
    return json.dumps({"paises": lista}, ensure_ascii=False, indent=1) + "\n"


def literal(valor):
    """Valor de Python como literal de PostgreSQL."""
    if valor is None:
        return "NULL"
    if isinstance(valor, bool):
        return "TRUE" if valor else "FALSE"
    if isinstance(valor, (int, float)):
        return repr(valor)
    if isinstance(valor, list):
        return "ARRAY[" + ", ".join(literal(v) for v in valor) + "]::TEXT[]"
    return "'" + str(valor).replace("'", "''") + "'"


def sql_texto(lista):
    columnas = ",\n".join(f"  {nombre} {tipo}" for nombre, tipo in COLUMNAS)
    nombres = ", ".join(nombre for nombre, _ in COLUMNAS)
    valores = ",\n".join("  (" + ", ".join(literal(f[nombre]) for nombre, _ in COLUMNAS) + ")" for f in lista)
    return (
        "-- Generado por generar_tabla.py (listado/tablas/exportes.py). No editar a mano. Para PostgreSQL.\n"
        "BEGIN;\n"
        "DROP TABLE IF EXISTS listado_paises;\n"
        f"CREATE TABLE listado_paises (\n{columnas}\n);\n"
        f"INSERT INTO listado_paises ({nombres}) VALUES\n{valores};\n"
        "COMMIT;\n")
