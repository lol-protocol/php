"""Lo que se mide de un archivo de texto: líneas, líneas de código, comentarios, datos en duro y emoji."""
import ast
import io
import re
import tokenize

EMOJI = re.compile("[\U0001F300-\U0001FAFF☀-➿⭐⭕←-⇿⬀-⯿\U0001F000-\U0001F2FF]")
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
                solo.update(range(doc.lineno, doc.end_lineno + 1))
    return len(con), len(solo)


def comentarios_almohadilla(texto):
    """Comentarios de YAML, INI y .gitignore: líneas que empiezan por # (o llevan ` #` al final)."""
    solo = sum(1 for l in texto.split("\n") if l.lstrip().startswith("#"))
    con = solo + sum(1 for l in texto.split("\n") if not l.lstrip().startswith("#") and re.search(r"\s#\s", l))
    return con, solo


def comentarios_marcado(texto):
    """Comentarios <!-- … --> de HTML y SVG."""
    n = sum(b.group(0).count("\n") + 1 for b in re.finditer(r"<!--.*?-->", texto, flags=re.S))
    return n, n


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
    vacias = sum(1 for l in texto.split("\n") if not l.strip())
    total = texto.count("\n") + (0 if texto.endswith("\n") or not texto else 1)
    return total - vacias - solo_comentario
