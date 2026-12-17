"""El esquema de la base SQLite de Listado-colores (ver exportes_sqlite.py)."""


ESQUEMA = """
CREATE TABLE colores (id TEXT PRIMARY KEY, hex TEXT NOT NULL, r INTEGER, g INTEGER, b INTEGER, forma_natural_en TEXT);
CREATE TABLE nombres (color_id TEXT, idioma TEXT, nombre TEXT, nombre_normalizado TEXT, PRIMARY KEY (color_id, idioma));
CREATE TABLE significados (color_id TEXT, idioma TEXT, psicologico TEXT, mistico TEXT, PRIMARY KEY (color_id, idioma));
CREATE TABLE alias (color_id TEXT, alias_id TEXT, tipo TEXT, PRIMARY KEY (color_id, alias_id));
CREATE TABLE evidencia (color_id TEXT PRIMARY KEY, base_psicologico TEXT, referencias_psicologico TEXT,
                        base_mistico TEXT, referencias_mistico TEXT);
CREATE TABLE culturales (color_id TEXT, ambito TEXT, matiz TEXT, solidez TEXT, referencias TEXT);
CREATE TABLE referencias (id TEXT PRIMARY KEY, tipo TEXT, cita TEXT, url TEXT, verificacion TEXT);
CREATE TABLE conceptos (concepto TEXT PRIMARY KEY, hex TEXT NOT NULL, hex_cotidiano TEXT);
CREATE TABLE lexico (concepto TEXT, idioma TEXT, forma TEXT, tipo TEXT, rasgos TEXT, forma_normalizada TEXT);
CREATE TABLE categorias (idioma TEXT, concepto TEXT, forma TEXT, categoria TEXT, ocurrencia TEXT, ejemplo TEXT,
                         PRIMARY KEY (idioma, concepto, categoria));
CREATE TABLE nombres_completos (nombre TEXT PRIMARY KEY, hex TEXT NOT NULL, curada INTEGER,
                                css_cercano TEXT, delta_e REAL, cercania TEXT);
CREATE INDEX nombres_por_nombre ON nombres (nombre);
CREATE INDEX nombres_por_normalizado ON nombres (nombre_normalizado, idioma);
CREATE INDEX lexico_por_forma ON lexico (forma, idioma);
CREATE INDEX lexico_por_normalizada ON lexico (forma_normalizada, idioma);
CREATE INDEX categorias_por_forma ON categorias (forma, idioma);
CREATE INDEX completos_por_hex ON nombres_completos (hex);
"""
