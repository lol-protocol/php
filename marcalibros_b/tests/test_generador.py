"""Tests del generador. Ejecutar desde la raíz: python -m pytest tests

Los hashes de referencia (tests/hashes_referencia.json) fijan la salida byte a byte.
Si cambias una plantilla a propósito, regenera con:
    python tests/test_generador.py --actualizar
"""
import functools
import hashlib
import json
import sys
from pathlib import Path

import numpy as np
import pytest
import yaml

RAIZ = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(RAIZ / "generator"))

from construccion.asignacion import cargar_animos, combinacion, recorrer  # noqa: E402
from construccion.franja_texto import INTENSIDADES_CALMA  # noqa: E402
from construccion.frases import cargar_frases, elegir_frase  # noqa: E402
from construccion.seleccion import SIN_COMPROBAR_VISIBILIDAD, _movimiento_de, elegir_pieza  # noqa: E402
from qa import UMBRAL_DUPLICADO, validar_taxonomia, validar_jpg, validar_svg  # noqa: E402
from plantillas import NOMBRES_ARQUETIPOS, PALETAS  # noqa: E402
from render_svg import a_svg  # noqa: E402

REFERENCIA = Path(__file__).with_name("hashes_referencia.json")
MOTIVOS = yaml.safe_load((RAIZ / "catalog" / "motivos.yaml").read_text(encoding="utf-8"))
ANIMOS = cargar_animos()
ESCENAS = set(NOMBRES_ARQUETIPOS)
CONFIG = yaml.safe_load((RAIZ / "catalog" / "taxonomia.yaml").read_text(encoding="utf-8"))


@functools.lru_cache(maxsize=None)
def _piezas():
    """Reproduce la generación completa en memoria, con la misma lógica que el build."""
    huellas, salida = {}, {}
    for mov, autor, v in recorrer(CONFIG):
        previas = {k: h for k, h in huellas.items() if k.startswith(mov["id"] + "-")}
        entrada, esc, h, _, problema = elegir_pieza(CONFIG, mov, autor, v, ANIMOS, previas)
        assert problema is None, f"{entrada['id']}: {problema}"
        huellas[entrada["id"]] = h
        salida[entrada["id"]] = (entrada, esc)
    return salida, huellas


def _hash_pieza(entrada, esc):
    if entrada["formato"] == "svg":
        return hashlib.sha256(a_svg(esc).encode("utf-8")).hexdigest()
    # JPG: la geometría de la escena (primitivas, semilla y grano), no los píxeles ni el códec: no dependen de Pillow
    return hashlib.sha256(json.dumps([esc.semilla, esc.grano, esc.primitivas], sort_keys=True).encode("utf-8")).hexdigest()


@pytest.mark.lento
def test_determinista():
    a, _ = _piezas()
    _piezas.cache_clear()  # de verdad otra vez, no la copia en caché
    b, _ = _piezas()
    assert {k: _hash_pieza(*v) for k, v in a.items()} == {k: _hash_pieza(*v) for k, v in b.items()}


@pytest.mark.lento
def test_hashes_de_referencia():
    piezas, _ = _piezas()
    esperado = json.loads(REFERENCIA.read_text(encoding="utf-8"))
    obtenido = {k: _hash_pieza(*v) for k, v in piezas.items()}
    assert obtenido == esperado, "la salida cambió: revisa y regenera con --actualizar si es intencional"


@pytest.mark.lento
def test_sin_duplicados_visuales():
    _, huellas = _piezas()
    ids = list(huellas)
    movimientos = [m["id"] for m in CONFIG["movimientos"]]
    for i, a in enumerate(ids):
        for b in ids[i + 1:]:
            # el movimiento se saca con _movimiento_de: «realismo» y «realismo-magico» comparten el primer trozo
            if _movimiento_de(a, movimientos) == _movimiento_de(b, movimientos):
                assert np.abs(huellas[a] - huellas[b]).mean() >= UMBRAL_DUPLICADO, f"{a} ≈ {b}"


def test_pares_arquetipo_paleta_unicos_por_autor():
    for mov in CONFIG["movimientos"]:
        for autor in mov["autores"]:
            pares = [combinacion(mov, autor, v, ANIMOS) for v in range(1, len(autor["obras"]) + 1)]
            assert len(set(pares)) == len(pares)


def test_taxonomia_coherente():
    assert validar_taxonomia(CONFIG, MOTIVOS, ANIMOS, ESCENAS, PALETAS) == []


def test_taxonomia_rechaza_verificado_sin_id_y_motivo_inexistente():
    import copy
    malo = copy.deepcopy(CONFIG)
    obra = malo["movimientos"][0]["autores"][0]["obras"][0]
    obra["gutenberg"]["estado"] = "verificado"
    obra["motivo"] = "dragon"
    assert len(validar_taxonomia(malo, MOTIVOS, ANIMOS, ESCENAS, PALETAS)) == 2


def test_taxonomia_rechaza_motivos_incoherentes():
    import copy
    malo = copy.deepcopy(CONFIG)
    obra = malo["movimientos"][0]["autores"][0]["obras"][0]
    obra.update(motivo="velero", animo="pastoral")  # velero exige escena marina
    assert any("exige escena" in p for p in validar_taxonomia(malo, MOTIVOS, ANIMOS, ESCENAS, PALETAS))
    obra.update(motivo="luna", animo="auroral")  # luna exige ánimo nocturno
    assert any("exige ánimo" in p for p in validar_taxonomia(malo, MOTIVOS, ANIMOS, ESCENAS, PALETAS))


def test_la_paleta_respeta_el_animo():
    for mov in CONFIG["movimientos"]:
        for autor in mov["autores"]:
            for v, obra in enumerate(autor["obras"], 1):
                assert combinacion(mov, autor, v, ANIMOS)[1] in ANIMOS[obra["animo"]]


def test_informe_gutenberg_con_respuesta_simulada():
    import verificar_gutenberg as vg
    falso = [{"id": 1, "title": "Rimas", "languages": ["es"],
              "authors": [{"name": "Bécquer, Gustavo Adolfo", "birth_year": 1836, "death_year": 1870}]}]
    texto = vg.informe(CONFIG, "romanticismo", buscar=lambda nombre: falso)
    assert "| 1 | Rimas | es | Bécquer, Gustavo Adolfo (1836–1870) |" in texto


def test_paletas_con_siluetas_legibles():
    import plantillas
    for nombre in plantillas.PALETAS:
        p = plantillas.paleta_legible(nombre)
        peor = min(plantillas.contraste(p["figura"], p[k]) for k in ("cielo_bajo", "lejos"))
        assert peor >= plantillas.MIN_CONTRASTE_FIGURA, f"{nombre}: figura {peor:.1f}:1"


def test_motivos_visibles_en_miniatura():
    from qa import MIN_PIXELES_MOTIVO
    manifiesto = json.loads((RAIZ / "catalog" / "manifest.json").read_text(encoding="utf-8"))
    for e in manifiesto["entradas"]:
        if e["motivo"] not in SIN_COMPROBAR_VISIBILIDAD:
            assert e["pixeles_motivo"] >= MIN_PIXELES_MOTIVO, f"{e['id']}: {e['motivo']}"


def test_franja_de_texto_en_el_manifest():
    from qa import MIN_CONTRASTE_TEXTO, OPACIDADES_VELO
    manifiesto = json.loads((RAIZ / "catalog" / "manifest.json").read_text(encoding="utf-8"))
    for e in manifiesto["entradas"]:
        assert e["texto_recomendado"] in ("claro", "oscuro")
        assert e["velo"] in (0.0, *OPACIDADES_VELO)
        assert e["calma_cielo"] in (0.0, *INTENSIDADES_CALMA)
        assert not (e["velo"] and e["calma_cielo"]), "o se calma el cielo o se pone velo, no ambas"
        assert len(e["franja"]) == 4
        if e["velo"] < OPACIDADES_VELO[-1]:  # solo el velo más fuerte puede quedarse corto
            assert e["contraste_texto"] >= MIN_CONTRASTE_TEXTO, e["id"]


@pytest.mark.lento
def test_motivo_no_invade_la_franja_de_texto():
    import plantillas
    piezas, _ = _piezas()
    for ident, (entrada, esc) in piezas.items():
        assert esc.franja is not None, ident
        if esc.bbox_motivo and entrada["motivo"] not in plantillas.AMBIENTALES:
            y0, y1 = esc.franja[1], esc.franja[3]
            assert esc.bbox_motivo[3] < y0 or esc.bbox_motivo[1] > y1, f"{ident}: el motivo pisa la franja"


def test_formato_vertical_1_a_7():
    from scene import ALTO, ANCHO
    assert (ANCHO, ALTO) == (200, 1400) and ALTO == 7 * ANCHO


def test_motivos_dentro_del_ancho():
    import plantillas
    piezas, _ = _piezas()
    for ident, (entrada, esc) in piezas.items():
        if esc.bbox_motivo and entrada["motivo"] not in plantillas.AMBIENTALES:
            assert esc.bbox_motivo[0] >= 0 and esc.bbox_motivo[2] <= 200, f"{ident}: motivo cortado"


def test_gutenberg_no_disponible_no_lleva_id():
    import copy
    malo = copy.deepcopy(CONFIG)
    obra = malo["movimientos"][0]["autores"][0]["obras"][0]
    obra["gutenberg"] = {"id": None, "estado": "no_disponible"}
    assert validar_taxonomia(malo, MOTIVOS, ANIMOS, ESCENAS, PALETAS) == []
    obra["gutenberg"] = {"id": 123, "estado": "no_disponible"}
    assert any("no_disponible" in p for p in validar_taxonomia(malo, MOTIVOS, ANIMOS, ESCENAS, PALETAS))


def test_frases_en_dominio_publico_y_dibujables():
    import texto
    from qa import validar_frases
    datos = cargar_frases()
    assert validar_frases(datos, texto.soporta) == []
    for lista in datos["movimientos"].values():
        for q in lista:
            _, alto = texto.componer(q["texto"], "" if q.get("original") else q["autor"], (16, 440, 184, 860), idioma=q.get("idioma"))
            assert alto <= 380, f"«{q['texto']}» no cabe en la franja"


def test_una_autoria_con_derechos_se_rechaza():
    import texto
    from qa import validar_frases
    datos = {"movimientos": {"x": [{"texto": "hola", "autor": "A", "obra": "o", "idioma": "es", "muerte": 2014, "estado": "sin_verificar"}]}}
    assert any("derechos" in p for p in validar_frases(datos, texto.soporta))


def test_reparto_de_frases_es_reproducible_y_ronda_la_mitad():
    frases = cargar_frases()
    ids = [f"{m['id']}-{a['id']}-{v:02d}" for m in CONFIG["movimientos"] for a in m["autores"] for v in range(1, 11)]
    primera = [elegir_frase(i, i.split("-")[0], frases) is not None for i in ids]
    assert primera == [elegir_frase(i, i.split("-")[0], frases) is not None for i in ids]
    assert 0.4 < sum(primera) / len(primera) < 0.6


def test_realismo_magico_solo_lleva_frases_originales():
    import texto
    from qa import validar_frases
    frases = cargar_frases()
    lista = frases["movimientos"]["realismo-magico"]
    assert len(lista) >= 12 and all(q["original"] and q["autor"] == "Marcalibros" for q in lista)
    assert validar_frases(frases, texto.soporta) == []
    # una «original» que cite a un autor real se rechaza
    mala = {"movimientos": {"x": [{"texto": "hola", "autor": "Gabriel García Márquez", "obra": "o", "idioma": "es", "original": True, "estado": "original"}]}}
    assert validar_frases(mala, texto.soporta)


def test_las_piezas_con_frase_la_llevan_dibujada():
    manifiesto = json.loads((RAIZ / "catalog" / "manifest.json").read_text(encoding="utf-8"))
    con = [e for e in manifiesto["entradas"] if e.get("frase")]
    assert 0.4 < len(con) / len(manifiesto["entradas"]) < 0.6  # alrededor de la mitad de las piezas
    for e in con[:25]:
        svg = (RAIZ / e["archivo"]).read_text(encoding="utf-8") if e["formato"] == "svg" else None
        if svg:
            assert "<use " in svg and "fill-rule" in svg, e["id"]


def test_frases_originales_van_sin_firma_y_las_demas_firmadas():
    import texto
    manifiesto = json.loads((RAIZ / "catalog" / "manifest.json").read_text(encoding="utf-8"))
    for e in manifiesto["entradas"]:
        if e.get("frase"):
            assert e["frase"]["firmada"] == (e["movimiento"] not in ("realismo-magico", "surrealismo")), e["id"]  # solo estos llevan frases originales
    solo, _ = texto.componer("Lee despacio", "", (16, 440, 184, 860))
    con, _ = texto.componer("Lee despacio", "Yo", (16, 440, 184, 860))
    assert len(solo) == 1 and len(con) == 2  # sin autoría no hay segundo bloque


@pytest.mark.lento
def test_archivos_del_catalogo_validos():
    manifiesto = json.loads((RAIZ / "catalog" / "manifest.json").read_text(encoding="utf-8"))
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
        piezas, _ = _piezas()
        REFERENCIA.write_text(
            json.dumps({k: _hash_pieza(*v) for k, v in sorted(piezas.items())}, indent=2) + "\n",
            encoding="utf-8")
        print(f"escrito {REFERENCIA} ({len(piezas)} piezas)")


def test_los_ids_de_autor_repetidos_son_solo_los_conocidos():
    """Varias tablas se indexan por el id del autor a secas (catalog/titulos-originales.yaml, `lengua_por_autor` de
    regiones.yaml): dos autores con el mismo id compartirían entradas. Hoy solo se repite `eliot` (George Eliot en
    Realismo y T. S. Eliot en Vanguardias), sin entradas en esas tablas y con la misma lengua; renombrar uno cambiaría
    los ids de sus 10 piezas y sus hashes. Un id nuevo repetido debe elegirse distinto."""
    from collections import Counter
    ids = Counter(a["id"] for m in CONFIG["movimientos"] for a in m["autores"])
    assert {k for k, n in ids.items() if n > 1} == {"eliot"}
    titulos = yaml.safe_load((RAIZ / "catalog" / "titulos-originales.yaml").read_text(encoding="utf-8")) or {}
    assert "eliot" not in titulos.get("autores", titulos)


def test_la_proporcion_de_frases_por_movimiento():
    frases = cargar_frases()
    por_mov = frases["reparto"].get("proporcion_por_movimiento", {})
    ids = {m["id"] for m in CONFIG["movimientos"]}
    assert set(por_mov) <= ids and all(0 <= p <= 1 for p in por_mov.values())
    for mov, proporcion in por_mov.items():
        piezas = [f"{mov}-{a['id']}-{v:02d}" for m in CONFIG["movimientos"] if m["id"] == mov for a in m["autores"] for v in range(1, 11)]
        con = [elegir_frase(i, mov, frases) for i in piezas]
        usadas = [f["texto"] for f in con if f]
        assert abs(len(usadas) / len(piezas) - proporcion) < 0.1, (mov, len(usadas))
        # el objetivo: ninguna frase se repite mucho más que la media
        repeticion = max(usadas.count(t) for t in set(usadas))
        assert repeticion <= 2 * len(usadas) / len(set(usadas)) + 1, (mov, repeticion)
