"""Manifiesto: una fila por archivo (o por familia de archivos generados) con lo que se puede medir y lo que se sabe de él."""
import ast
import fnmatch
import io
import json
import os
import re
import tokenize
from generar_manifiesto_datos import FILAS, VERSION_PROBADA
from generar_rutas import RAIZ

MANIFIESTO = RAIZ / "manifiesto.tsv"

COLUMNAS = ("archivo", "emoji", "que_es", "lenguaje", "version_probada", "version_minima_detectada", "archivos",
            "lineas", "lineas_de_codigo", "bytes", "definiciones", "lineas_de_comentario", "tiene_comentarios",
            "datos_en_duro", "contiene_emojis", "generado", "se_edita_a_mano", "probado_por", "calidad", "nota_de_calidad")

LENGUAJES = {".py": "Python", ".php": "PHP", ".json": "JSON", ".md": "Markdown", ".svg": "SVG", ".csv": "CSV",
             ".html": "HTML", ".tsv": "TSV"}
NO_APLICA = "—"
EMOJI = re.compile("[\U0001F300-\U0001FAFF☀-➿⭐⭕←-⇿⬀-⯿\U0001F000-\U0001F2FF]")
_MINIMO_DE_DATO = 25   # nodos de un literal de Python para llamarlo «dato en duro»
_LINEAS_DE_TEXTO = 12  # líneas de un texto de Python (plantilla, HTML…) para llamarlo «dato en duro»


def lineas_de_comentario_python(texto):
    """(líneas con comentario o docstring, líneas de solo comentario o docstring) de un archivo Python."""
    lineas = texto.split("\n")
    solo = set()
    con = set()
    for t in tokenize.generate_tokens(io.StringIO(texto).readline):
        if t.type == tokenize.COMMENT:
            con.add(t.start[0])
            if not lineas[t.start[0] - 1][:t.start[1]].strip():
                solo.add(t.start[0])
    for nodo in ast.walk(ast.parse(texto)):
        if isinstance(nodo, (ast.Module, ast.ClassDef, ast.FunctionDef, ast.AsyncFunctionDef)):
            doc = nodo.body[0] if nodo.body else None
            if isinstance(doc, ast.Expr) and isinstance(doc.value, ast.Constant) and isinstance(doc.value.value, str):
                rango = range(doc.lineno, doc.end_lineno + 1)
                con.update(rango)
                solo.update(rango)
    return len(con), len(solo)


def lineas_de_comentario_php(texto):
    """(líneas con comentario, líneas de solo comentario) de un archivo PHP: //, # y /* … */ (las de #[ son atributos)."""
    con = solo = 0
    en_bloque = False
    for linea in texto.split("\n"):
        limpia = linea.strip()
        if en_bloque:
            con += 1
            solo += 1
            en_bloque = "*/" not in limpia
        elif limpia.startswith("/*"):
            con += 1
            solo += 1
            en_bloque = "*/" not in limpia
        elif limpia.startswith("//") or (limpia.startswith("#") and not limpia.startswith("#[")):
            con += 1
            solo += 1
        elif re.search(r"\s//\s", linea) and "'//" not in linea and '"//' not in linea and "://" not in linea:
            con += 1
    return con, solo


def lineas_de_comentario_html(texto):
    """(líneas con comentario, líneas de solo comentario) de un HTML o SVG: <!-- … -->."""
    con = solo = 0
    for bloque in re.finditer(r"<!--.*?-->", texto, flags=re.S):
        n = bloque.group(0).count("\n") + 1
        con += n
        solo += n
    return con, solo


def datos_en_duro_python(texto):
    """Cuántos literales de datos (listas, tuplas, diccionarios, conjuntos o textos largos) hay en el nivel superior de un Python."""
    cuenta = 0
    for nodo in ast.parse(texto).body:
        valor = nodo.value if isinstance(nodo, (ast.Assign, ast.AnnAssign)) else None
        if isinstance(valor, (ast.List, ast.Tuple, ast.Dict, ast.Set)) and sum(1 for _ in ast.walk(valor)) >= _MINIMO_DE_DATO:
            cuenta += 1
        elif isinstance(valor, ast.Constant) and isinstance(valor.value, str) and valor.value.count("\n") + 1 >= _LINEAS_DE_TEXTO:
            cuenta += 1
    return cuenta


def datos_en_duro_php(texto):
    """Cuántas constantes de PHP son un array de 5 líneas o más."""
    cuenta = 0
    lineas = texto.split("\n")
    i = 0
    while i < len(lineas):
        if re.search(r"\bconst\s+\w+\s*=\s*\[", lineas[i]):
            profundidad, j = 0, i
            while j < len(lineas):
                profundidad += lineas[j].count("[") - lineas[j].count("]")
                if profundidad <= 0:
                    break
                j += 1
            cuenta += (j - i + 1) >= 5
            i = j
        i += 1
    return cuenta


def version_minima_python(texto):
    """«≥3.9»: la versión de Python más baja que fija la sintaxis detectada, o None si no se detecta ninguna.

    Solo ve lo que se reconoce en el árbol (:=, argumentos solo posicionales, `dict | dict`, removeprefix y
    removesuffix, zip(strict=), match y except*): no es una garantía, y nada se probó por debajo de VERSION_PROBADA.
    """
    minima = None
    for nodo in ast.walk(ast.parse(texto)):
        if isinstance(nodo, ast.NamedExpr) or (isinstance(nodo, ast.arguments) and nodo.posonlyargs):
            nueva = (3, 8)
        elif isinstance(nodo, ast.BinOp) and isinstance(nodo.op, ast.BitOr) and any(isinstance(x, (ast.Dict, ast.DictComp)) for x in (nodo.left, nodo.right)):
            nueva = (3, 9)
        elif isinstance(nodo, ast.Attribute) and nodo.attr in ("removeprefix", "removesuffix"):
            nueva = (3, 9)
        elif isinstance(nodo, ast.Call) and isinstance(nodo.func, ast.Name) and nodo.func.id == "zip" and any(k.arg == "strict" for k in nodo.keywords):
            nueva = (3, 10)
        elif isinstance(nodo, ast.Match):
            nueva = (3, 10)
        elif isinstance(nodo, ast.TryStar):
            nueva = (3, 11)
        else:
            continue
        minima = max(minima or nueva, nueva)
    return None if minima is None else "≥" + ".".join(map(str, minima))


def version_minima_php(texto):
    """«≥8.1»: la versión de PHP más baja que fija la sintaxis detectada, o None si no se detecta ninguna (no es una garantía)."""
    minima = None
    detectores = (((8, 1), r"\w+\(\.\.\.\)|\breadonly\b|\benum\s+\w+|:\s*never\b|\bnew\s+in\b"),
                  ((8, 0), r"\bmatch\s*\(|\?->|\bmixed\b|\bstr_contains\(|\bstr_starts_with\(|\bstr_ends_with\("))
    for version, patron in detectores:
        if re.search(patron, texto):
            minima = max(minima or version, version)
    return None if minima is None else "≥" + ".".join(map(str, minima))


def definiciones(ruta, texto):
    """Funciones y clases de un Python o PHP, o claves de nivel superior de un JSON; None si no aplica."""
    if ruta.suffix == ".py":
        return sum(isinstance(n, (ast.FunctionDef, ast.AsyncFunctionDef, ast.ClassDef)) for n in ast.walk(ast.parse(texto)))
    if ruta.suffix == ".php":
        return len(re.findall(r"\bfunction\s+\w+|\bclass\s+\w+", texto))
    if ruta.suffix == ".json":
        valor = json.loads(texto)
        return len(valor) if isinstance(valor, (dict, list)) else None
    return None


def medidas(ruta, texto):
    """Lo que se mide de un archivo: dict con las columnas numéricas y las banderas."""
    sufijo = ruta.suffix
    lineas = texto.count("\n") + (not texto.endswith("\n") and bool(texto))
    no_vacias = sum(1 for linea in texto.split("\n") if linea.strip())
    if sufijo == ".py":
        con, solo = lineas_de_comentario_python(texto)
        duro = datos_en_duro_python(texto)
    elif sufijo == ".php":
        con, solo = lineas_de_comentario_php(texto)
        duro = datos_en_duro_php(texto)
    elif sufijo in (".html", ".svg"):
        con, solo = lineas_de_comentario_html(texto)
        duro = None
    else:
        con = solo = None
        duro = None
    codigo = no_vacias - (solo or 0)
    dato = definiciones(ruta, texto)
    return {
        "lenguaje": LENGUAJES[sufijo],
        "lineas": lineas,
        "lineas_de_codigo": codigo,
        "bytes": len(texto.encode("utf-8")),
        "definiciones": dato,
        "lineas_de_comentario": con,
        "datos_en_duro": duro,
        "contiene_emojis": bool(EMOJI.search(texto)),
        "minima": version_minima_python(texto) if sufijo == ".py" else version_minima_php(texto) if sufijo == ".php" else None,
    }


def _texto(valor):
    return NO_APLICA if valor is None else str(valor)


def _si_no(valor):
    return NO_APLICA if valor is None else ("sí" if valor else "no")


def archivos_del_proyecto(esperados):
    """{ruta relativa (con /): ruta absoluta} de los archivos del proyecto, más los que se van a generar."""
    todos = {}
    for carpeta, subcarpetas, nombres in os.walk(RAIZ):
        subcarpetas[:] = sorted(d for d in subcarpetas if not d.startswith(".") and d not in ("__pycache__", "node_modules"))
        for nombre in nombres:
            if not nombre.startswith(".") and not nombre.endswith(".pyc"):
                ruta = RAIZ / os.path.relpath(os.path.join(carpeta, nombre), RAIZ)
                todos[ruta.relative_to(RAIZ).as_posix()] = ruta
    for ruta in [*esperados, MANIFIESTO]:  # el manifiesto también cuenta, aunque todavía no exista
        todos[ruta.relative_to(RAIZ).as_posix()] = ruta
    return todos


def manifiesto_de(esperados):
    """El texto de manifiesto.tsv. `esperados` es {ruta: texto} de lo que genera generar.py: de esos se mide el texto
    que se va a escribir, no el que haya en disco, para que --comprobar no dependa del orden en que se genera."""
    todos = archivos_del_proyecto(esperados)
    sin_fila = sorted(r for r in todos if not any(fnmatch.fnmatchcase(r, p) for p, *_ in FILAS))
    if sin_fila:
        raise ValueError(f"sin fila en generar_manifiesto_datos.FILAS: {sin_fila}")
    filas = ["\t".join(COLUMNAS)]
    for patron, que_es, emoji, generado, edita, probado, calidad, nota in FILAS:
        coinciden = sorted(r for r in todos if fnmatch.fnmatchcase(r, patron))
        if not coinciden:
            raise ValueError(f"la fila {patron!r} de generar_manifiesto_datos.FILAS no coincide con ningún archivo")
        propio = any(todos[r] == MANIFIESTO for r in coinciden)
        mediciones = []
        for relativa in coinciden:
            ruta = todos[relativa]
            if ruta == MANIFIESTO:  # no se mide a sí mismo: su tamaño dependería de su propio contenido
                mediciones.append({campo: None for campo in ("lineas", "lineas_de_codigo", "bytes", "definiciones", "lineas_de_comentario",
                                                              "datos_en_duro", "contiene_emojis", "minima")} | {"lenguaje": "TSV"})
                continue
            texto = esperados[ruta] if ruta in esperados else ruta.read_text(encoding="utf-8")
            mediciones.append(medidas(ruta, texto))
        unico = len(mediciones) == 1
        suma = lambda campo: None if propio or any(m[campo] is None for m in mediciones) else sum(m[campo] for m in mediciones)
        lenguaje = mediciones[0]["lenguaje"]
        if lenguaje not in ("Python", "PHP"):
            probada = minima = None
        else:
            probada, minima = VERSION_PROBADA[lenguaje], mediciones[0]["minima"]
        columnas = {
            "archivo": patron, "emoji": emoji, "que_es": que_es, "lenguaje": lenguaje,
            "version_probada": _texto(probada), "version_minima_detectada": _texto(minima if unico else None),
            "archivos": str(len(coinciden)), "lineas": _texto(suma("lineas")), "lineas_de_codigo": _texto(suma("lineas_de_codigo")),
            "bytes": _texto(suma("bytes")), "definiciones": _texto(suma("definiciones") if unico else None),
            "lineas_de_comentario": _texto(suma("lineas_de_comentario")),
            "tiene_comentarios": _si_no(None if propio or suma("lineas_de_comentario") is None else suma("lineas_de_comentario") > 0),
            "datos_en_duro": NO_APLICA if suma("datos_en_duro") is None else f"{'sí' if suma('datos_en_duro') else 'no'} ({suma('datos_en_duro')})",
            "contiene_emojis": _si_no(None if propio else any(m["contiene_emojis"] for m in mediciones)),
            "generado": generado, "se_edita_a_mano": edita, "probado_por": probado, "calidad": calidad, "nota_de_calidad": nota,
        }
        valores = [columnas[c] for c in COLUMNAS]
        if any(re.search(r"[\t\n\r\"]", v) for v in valores):
            raise ValueError(f"la fila {patron!r} tiene un tabulador, un salto de línea o unas comillas")
        filas.append("\t".join(valores))
    return "\n".join(filas) + "\n"


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
