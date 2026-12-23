"""Compara lo que PostgreSQL cargó de exportes/paises.sql con exportes/paises.json, valor por valor.

Uso: python3 pruebas/comparar_exportes.py cargado.json   (el json_agg de la tabla; lo corre la CI)
"""
import json
import sys
from pathlib import Path

JSON = Path(__file__).resolve().parent.parent / "exportes" / "paises.json"


def diferencias(esperados, cargados):
    """Un texto por cada país que falta o sobra y por cada valor distinto."""
    a, b = ({f["codigo"]: f for f in filas} for filas in (esperados, cargados))
    difs = [f"{c}: solo está en {'el JSON' if c in a else 'PostgreSQL'}" for c in sorted(a.keys() ^ b.keys())]
    if len(b) != len(cargados):
        difs.append("PostgreSQL tiene códigos repetidos")
    for c in sorted(a.keys() & b.keys()):
        difs += [f"{c}.{k}: JSON {a[c].get(k)!r}, PostgreSQL {b[c].get(k)!r}"
                 for k in sorted(a[c].keys() | b[c].keys()) if a[c].get(k) != b[c].get(k)]
    return difs


if __name__ == "__main__":
    esperados = json.loads(JSON.read_text(encoding="utf-8"))["paises"]
    difs = diferencias(esperados, json.loads(Path(sys.argv[1]).read_text(encoding="utf-8") or "null") or [])
    if difs:
        sys.exit("\n".join(difs[:20] + [f"{len(difs)} diferencias"]))
    print(f"{len(esperados)} países: PostgreSQL y JSON coinciden en todos los valores")
