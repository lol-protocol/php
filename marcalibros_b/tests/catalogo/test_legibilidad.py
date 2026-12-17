"""Legibilidad de las piezas: siluetas, motivos visibles, franja de texto y formato."""
import json

import pytest
from construccion.franja_texto import INTENSIDADES_CALMA
from construccion.seleccion import SIN_COMPROBAR_VISIBILIDAD

from apoyo_generador import RAIZ, _piezas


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
    from nucleo.escena import ALTO, ANCHO
    assert (ANCHO, ALTO) == (200, 1400) and ALTO == 7 * ANCHO


def test_motivos_dentro_del_ancho():
    import plantillas
    piezas, _ = _piezas()
    for ident, (entrada, esc) in piezas.items():
        if esc.bbox_motivo and entrada["motivo"] not in plantillas.AMBIENTALES:
            assert esc.bbox_motivo[0] >= 0 and esc.bbox_motivo[2] <= 200, f"{ident}: motivo cortado"
