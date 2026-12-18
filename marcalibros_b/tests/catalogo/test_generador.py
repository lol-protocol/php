"""Tests del generador. Ejecutar desde la raíz: python -m pytest tests

Los hashes de referencia (tests/catalogo/hashes_referencia.json) fijan la salida byte a byte.
Si cambias una plantilla a propósito, regenera con:
    python tests/catalogo/test_generador.py --actualizar
"""
import hashlib
import json
import sys
from pathlib import Path

import numpy as np

for _c in ("generator", "generator/bin", "tests/apoyo"):  # al ejecutarlo como script (--actualizar) no hay conftest
    sys.path.insert(0, str(Path(__file__).resolve().parents[2] / _c))
import pytest  # noqa: E402
from construccion.asignacion import combinacion  # noqa: E402
from construccion.seleccion import movimiento_de  # noqa: E402
from qa import UMBRAL_DUPLICADO, validar_jpg, validar_svg  # noqa: E402
from apoyo_generador import ANIMOS, CONFIG, RAIZ, REFERENCIA, hash_de_pieza, piezas_generadas  # noqa: E402
from nucleo.rutas import del_manifest

@pytest.mark.lento
def test_determinista():
    a, _ = piezas_generadas()
    piezas_generadas.cache_clear()  # de verdad otra vez, no la copia en caché
    b, _ = piezas_generadas()
    assert {k: hash_de_pieza(*v) for k, v in a.items()} == {k: hash_de_pieza(*v) for k, v in b.items()}


@pytest.mark.lento
def test_hashes_de_referencia():
    piezas, _ = piezas_generadas()
    esperado = json.loads(REFERENCIA.read_text(encoding="utf-8"))
    obtenido = {k: hash_de_pieza(*v) for k, v in piezas.items()}
    assert obtenido == esperado, "la salida cambió: revisa y regenera con --actualizar si es intencional"


@pytest.mark.lento
def test_sin_duplicados_visuales():
    _, huellas = piezas_generadas()
    ids = list(huellas)
    movimientos = [m["id"] for m in CONFIG["movimientos"]]
    for i, a in enumerate(ids):
        for b in ids[i + 1:]:
            # el movimiento se saca con movimiento_de: «realismo» y «realismo-magico» comparten el primer trozo
            if movimiento_de(a, movimientos) == movimiento_de(b, movimientos):
                assert np.abs(huellas[a] - huellas[b]).mean() >= UMBRAL_DUPLICADO, f"{a} ≈ {b}"


def test_pares_arquetipo_paleta_unicos_por_autor():
    for mov in CONFIG["movimientos"]:
        for autor in mov["autores"]:
            pares = [combinacion(mov, autor, v, ANIMOS) for v in range(1, len(autor["obras"]) + 1)]
            assert len(set(pares)) == len(pares)


@pytest.mark.lento
def test_archivos_del_catalogo_validos():
    manifiesto = del_manifest()
    for e in manifiesto["entradas"]:
        ruta = RAIZ / e["archivo"]
        assert hashlib.sha256(ruta.read_bytes()).hexdigest() == e["sha256"], e["id"]
        assert not (validar_svg(ruta) if e["formato"] == "svg" else validar_jpg(ruta)), e["id"]
        if e["formato"] == "jpg":  # alta densidad: 400×2800, mismo hash que el manifest
            ruta2 = RAIZ / e["archivo_2x"]
            assert hashlib.sha256(ruta2.read_bytes()).hexdigest() == e["sha256_2x"], e["id"]
            assert not validar_jpg(ruta2, 2), e["id"]
        else:
            assert "archivo_2x" not in e, e["id"]


if __name__ == "__main__":
    if "--actualizar" in sys.argv:
        piezas, _ = piezas_generadas()
        REFERENCIA.write_text(
            json.dumps({k: hash_de_pieza(*v) for k, v in sorted(piezas.items())}, indent=2) + "\n",
            encoding="utf-8")
        print(f"escrito {REFERENCIA} ({len(piezas)} piezas)")
