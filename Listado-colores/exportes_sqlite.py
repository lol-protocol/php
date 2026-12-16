"""Exporte a una base SQLite: el esquema, su construcción y su comprobación."""
import sqlite3
from pathlib import Path
from normalizacion import normalizar
from exportes_esquema import ESQUEMA
from exportes_jsonl import _rgb
from md import codigos_de


def construir_sqlite(ruta, d):
    """Construye la base en `ruta` (o en memoria con ':memory:') y devuelve la conexión abierta."""
    if ruta != ":memory:":
        Path(ruta).unlink(missing_ok=True)
    conexion = sqlite3.connect(ruta)
    conexion.executescript(ESQUEMA)
    codigos = codigos_de(d["idiomas"])
    colores, nombres, significados, alias = [], [], [], []
    for f in d["anotada"]:
        n = f["nombre_ingles"]
        r, g, b = _rgb(f["hex"])
        colores.append((n, f["hex"], r, g, b, f["forma_natural_en"]))
        for c in codigos:
            nombre = f["forma_natural_en"] if c == "en" else f[f"nombre_{c}"]
            nombres.append((n, c, nombre, normalizar(nombre, c)))
            psico, mistico = ((f["significado_psicologico"], f["significado_mistico"]) if c == "es"
                              else d["significados"][(c, n)])
            significados.append((n, c, psico, mistico))
        alias += [(n, otro, tipo) for otro, tipo in d["alias"][n]]
    conexion.executemany("INSERT INTO colores VALUES (?,?,?,?,?,?)", colores)
    conexion.executemany("INSERT INTO nombres VALUES (?,?,?,?)", nombres)
    conexion.executemany("INSERT INTO significados VALUES (?,?,?,?)", significados)
    conexion.executemany("INSERT INTO alias VALUES (?,?,?)", alias)
    conexion.executemany("INSERT INTO evidencia VALUES (?,?,?,?,?)", [
        (n, e["base_psicologico"], e["referencias_psicologico"], e["base_mistico"], e["referencias_mistico"])
        for n, e in d["evidencia"].items()])
    conexion.executemany("INSERT INTO culturales VALUES (?,?,?,?,?)", [
        (f["color"], f["ambito"], f["matiz"], f["solidez"], f["referencias"]) for f in d["culturales"]])
    conexion.executemany("INSERT INTO referencias VALUES (?,?,?,?,?)", [
        (f["id"], f["tipo"], f["cita"], f["url"], f["verificacion"]) for f in d["referencias"]])
    conexion.executemany("INSERT INTO conceptos VALUES (?,?,?)", [
        (c, h, d["hex_cotidiano"].get(c, "")) for c, h in sorted(d["hex_concepto"].items())])
    conexion.executemany("INSERT INTO lexico VALUES (?,?,?,?,?,?)", [
        (f["concepto"], f["idioma"], f["forma"], f["tipo"], f["rasgos"], normalizar(f["forma"], f["idioma"]))
        for f in d["lexico"]])
    conexion.executemany("INSERT INTO categorias VALUES (?,?,?,?,?,?)", [
        tuple(f[c] for c in ("idioma", "concepto", "forma", "categoria", "ocurrencia", "ejemplo")) for f in d["categorias"]])
    conexion.executemany("INSERT INTO nombres_completos VALUES (?,?,?,?,?,?)", [
        (f["nombre_ingles"], f["hex"], 1 if f["curada"] == "x" else 0, css, float(f"{distancia:.2f}"), cercania)
        for f, (css, distancia, cercania) in zip(d["completa"], d["cercanias"])])
    conexion.commit()
    return conexion


def comprobar_sqlite(d):
    """Construye la base en memoria y devuelve la lista de recuentos que no coinciden con los CSV."""
    conexion = construir_sqlite(":memory:", d)
    esperados = {
        "colores": len(d["anotada"]),
        "nombres": len(d["anotada"]) * len(d["idiomas"]),
        "significados": len(d["anotada"]) * len(d["idiomas"]),
        "evidencia": len(d["anotada"]),
        "culturales": len(d["culturales"]),
        "referencias": len(d["referencias"]),
        "lexico": len(d["lexico"]),
        "categorias": len(d["categorias"]),
        "nombres_completos": len(d["completa"]),
    }
    fallos = []
    for tabla, esperado in esperados.items():
        (real,) = conexion.execute(f"SELECT count(*) FROM {tabla}").fetchone()
        if real != esperado:
            fallos.append(f"{tabla}: {real} filas, se esperaban {esperado}")
    # Una consulta que cruza tablas, como la que haría quien use la base.
    (cruce,) = conexion.execute(
        "SELECT count(*) FROM nombres n JOIN significados s ON s.color_id = n.color_id AND s.idioma = n.idioma "
        "JOIN colores c ON c.id = n.color_id").fetchone()
    if cruce != esperados["nombres"]:
        fallos.append(f"el cruce nombres-significados-colores da {cruce} filas, se esperaban {esperados['nombres']}")
    conexion.close()
    return fallos


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
