"""El texto de una receta: lo que no se puede escribir se rechaza con un mensaje, en el servidor y en la página."""
import json
import re
import shutil
import subprocess
import unicodedata

import pytest

import editor
from apoyo_editor import MANIFIESTO
from datos_editor import datos, pagina

FONDO = {"tipo": "generado", "paleta": "noche", "arquetipo": "colinas"}
JS = pagina.PAGINA.parent / "js"


def _dibujar(frase, autor="", fondo=FONDO):
    return editor.renderizar_receta({"fondo": fondo, "texto": {"frase": frase, "autor": autor}}, MANIFIESTO, usuario="u1")


@pytest.mark.parametrize("frase, autor, mensaje", [
    ("Te quiero ❤", "", "caracteres: ❤"), ("Hola", "古", "caracteres: 古"), ("a" * 120, "", "palabra"), ("   ", "", "vacía")])
def test_lo_que_no_se_puede_escribir_se_rechaza_con_un_mensaje(frase, autor, mensaje):
    with pytest.raises(editor.ErrorEditor, match=mensaje):
        _dibujar(frase, autor)


def test_una_tilde_suelta_se_une_a_su_letra():
    suelta = unicodedata.normalize("NFD", "canción")
    assert suelta != "canción" and _dibujar(suelta)[0].tobytes() == _dibujar("canción")[0].tobytes()


def test_la_pagina_sabe_donde_va_el_texto_de_cada_plantilla():
    d = datos()
    for e in MANIFIESTO["entradas"]:
        assert d["catalogo"]["franjas"].get(e["id"], d["franja"]["y0"]) == e["franja"][1], e["id"]
    assert d["catalogo"]["franjas"]  # hay piezas con la franja fuera del centro


@pytest.mark.skipif(shutil.which("node") is None, reason="hace falta node")
def test_la_pagina_rechaza_los_mismos_caracteres_que_el_servidor():
    muestra = "Año — «¿qué?» œ α ж ❤ 古 ا 🙂"
    guion = f"var D = {{ caracteres: {json.dumps(datos()['caracteres'])} }};" + (JS / "texto.js").read_text(encoding="utf-8")
    guion += f"console.log(JSON.stringify(sinGlifo({json.dumps(muestra)})));"
    r = subprocess.run(["node", "-"], input=guion, capture_output=True, text=True, check=True)
    with pytest.raises(editor.ErrorEditor) as error:
        _dibujar(muestra)
    assert set(json.loads(r.stdout)) == set(re.sub(r".*: ", "", str(error.value)).split()) == set("❤古ا🙂")
