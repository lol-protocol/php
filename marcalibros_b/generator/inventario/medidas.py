"""Lo que se mide de un archivo de texto: líneas, líneas de código, comentarios, datos en duro y emoji."""
import ast
import io
import re
import tokenize

EMOJI = re.compile("[\U0001F300-\U0001FAFF☀-➿⭐⭕←-⇿⬀-⯿\U0001F000-\U0001F2FF]")
MARCADO = re.compile(r"<!--.*?-->", re.S)
GUION = re.compile(r"/\*.*?\*/|(?<!\S)//[^\n]*", re.S)  # con espacio delante: el // de una URL no cuenta
MIN_NODOS_DATO = 25   # nodos de un literal de Python para llamarlo «dato en duro»
MIN_LINEAS_TEXTO = 12  # líneas de un texto de Python (plantilla, HTML…) para llamarlo «dato en duro»


def comentarios_python(texto):
    """(líneas con comentario o docstring, líneas que son solo eso)."""
    lineas = texto.split("\n")
    con, solo = set(), set()
    for t in tokenize.generate_tokens(io.StringIO(texto).readline):
        if t.type == tokenize.COMMENT:
            con.add(t.start[0])
            if not lineas[t.start[0] - 1][:t.start[1]].strip():
                solo.add(t.start[0])
    for nodo in ast.walk(ast.parse(texto)):
        if isinstance(nodo, (ast.Module, ast.ClassDef, ast.FunctionDef, ast.AsyncFunctionDef)):
            doc = nodo.body[0] if nodo.body else None
            if isinstance(doc, ast.Expr) and isinstance(doc.value, ast.Constant) and isinstance(doc.value.value, str):
                con.update(range(doc.lineno, doc.end_lineno + 1))
                solo.update(n for n in range(doc.lineno, doc.end_lineno + 1) if lineas[n - 1].strip())  # las vacías ya se descuentan
    return len(con), len(solo)


def comentarios_almohadilla(texto):
    """Comentarios de YAML, INI y .gitignore: líneas que empiezan por # (o llevan ` #` al final)."""
    solo = sum(1 for linea in texto.split("\n") if linea.lstrip().startswith("#"))
    con = solo + sum(1 for linea in texto.split("\n") if not linea.lstrip().startswith("#") and re.search(r"\s#\s", linea))
    return con, solo


def comentarios_en_bloque(texto, patron):
    """Comentarios que casan con `patron`: <!-- … --> (MARCADO) o /* … */ y // … (GUION)."""
    con = set()
    for m in patron.finditer(texto):
        primera = texto.count("\n", 0, m.start())
        con.update(range(primera, primera + m.group(0).count("\n") + 1))
    sin_comentarios = patron.sub(lambda m: "\n" * m.group(0).count("\n"), texto).split("\n")
    return len(con), sum(1 for antes, queda in zip(texto.split("\n"), sin_comentarios, strict=True) if antes.strip() and not queda.strip())


def datos_python(texto):
    """Literales grandes (listas, diccionarios, tuplas, conjuntos o textos largos) en el nivel superior."""
    cuenta = 0
    for nodo in ast.parse(texto).body:
        valor = getattr(nodo, "value", None)
        if isinstance(valor, ast.Constant) and isinstance(valor.value, str):
            cuenta += valor.value.count("\n") + 1 >= MIN_LINEAS_TEXTO and not isinstance(nodo, ast.Expr)
        elif isinstance(valor, (ast.List, ast.Dict, ast.Tuple, ast.Set)):
            cuenta += sum(1 for _ in ast.walk(valor)) >= MIN_NODOS_DATO
    return cuenta


def definiciones_python(texto):
    """Funciones y clases (de cualquier nivel)."""
    return sum(isinstance(n, (ast.FunctionDef, ast.AsyncFunctionDef, ast.ClassDef)) for n in ast.walk(ast.parse(texto)))


def lineas_de_codigo(texto, solo_comentario):
    """Líneas no vacías que no son solo comentario."""
    return sum(1 for linea in texto.split("\n") if linea.strip()) - solo_comentario
