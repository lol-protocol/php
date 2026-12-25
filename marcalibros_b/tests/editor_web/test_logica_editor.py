"""La lógica de editor/js/ ejecutada con node: los controles cambian el dibujo y el recorte cabe en la imagen guardada."""
import json
import re
import shutil
import subprocess

import pytest

import editor
import moderacion
from datos_editor import pagina

pytestmark = pytest.mark.skipif(shutil.which("node") is None, reason="hace falta node")
JS = pagina.PAGINA.parent / "js"

# Un lienzo que apunta cada orden, y lo que base.js daría a los módulos.
PREPARACION = """
var W = 200, H = 1400, MIN_ANCHO = %d, MIN_ALTO = %d, LADO_GUARDADO = %d;
var PALETAS_TODAS = { p: { a: "a", b: "b", s: "s", l: "l", c: "c", f: "f" } };
var estado = { paleta: "p", arq: "colinas", motivo: "ninguno", semilla: 7, zoom: 1, px: 0.5, py: 0.5 };
function rng() { return function () { return 0.5; }; }
function lienzo() { var o = []; return new Proxy({ o: o }, { set: function (t, k, v) { o.push(k + v); return true; },
  get: function (t, k) { return k === "o" ? o : function () { o.push(k + JSON.stringify([].slice.call(arguments))); return { addColorStop: function () {} }; }; } }); }
""" % (editor.MIN_ANCHO, editor.MIN_ALTO, editor.LADO_MAXIMO_GUARDADO)


def _ejecutar(modulo, codigo):
    guion = PREPARACION + "".join((JS / m).read_text(encoding="utf-8") for m in ("dibujo.js", modulo)) + codigo
    r = subprocess.run(["node", "-"], input=guion, capture_output=True, text=True, check=False)
    assert r.returncode == 0, r.stderr
    return json.loads(r.stdout)


def test_composicion_y_motivo_cambian_la_vista_previa():
    dibujos = _ejecutar("fondos.js", """
var salida = {};
["colinas", "montanas", "llanura"].forEach(function (arq) { ["ninguno", "luna", "cipres", "arbol"].forEach(function (motivo) {
  estado.arq = arq; estado.motivo = motivo; var c = lienzo(); pintarGenerado(c); salida[arq + "/" + motivo] = c.o.join(";"); }); });
console.log(JSON.stringify(salida));""")
    assert len(dibujos) == 12 and len(set(dibujos.values())) == 12


@pytest.mark.parametrize("tam", [(50, 350), (300, 354), (600, 1500), (4001, 5333), (7999, 2999), (400, 7993)])
def test_el_recorte_cabe_en_la_imagen_guardada_y_es_el_que_se_ve(tam):
    casos = _ejecutar("imagen.js", """
var salida = [], img = { width: %d, height: %d };
[1, 1.7, 4].forEach(function (z) { [0, 0.5, 1].forEach(function (p) { estado.zoom = z; estado.px = estado.py = p; salida.push(recorteDe(img)); }); });
console.log(JSON.stringify(salida));""" % tam)
    escala = min(1, editor.LADO_MAXIMO_GUARDADO / max(tam))
    for r in casos:
        assert r["ancho"] >= editor.MIN_ANCHO and r["alto"] == 7 * r["ancho"] and min(r["x"], r["y"]) >= 0
        assert r["x"] + r["ancho"] <= int(tam[0] * escala) and r["y"] + r["alto"] <= int(tam[1] * escala)
        assert r["fuente"] == pytest.approx([r[k] / escala for k in ("x", "y", "ancho", "alto")])


def test_el_texto_inicial_de_la_pagina_pasa_la_moderacion():
    html = pagina.PAGINA.read_text(encoding="utf-8")
    frase = re.search(r'<textarea id="frase"[^>]*>(.*?)</textarea>', html)[1]
    autor = re.search(r'<input id="autor"[^>]*?(?: value="([^"]*)")?>', html)[1] or ""
    assert moderacion.revisar_texto(frase) == [] and moderacion.revisar_texto(autor) == []
