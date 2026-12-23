"""La página del editor: sus datos al día, paletas, catálogo y género de cada plantilla."""
import json
import re
import shutil
import subprocess

import datos_editor
import editor_datos
import plantillas
import pytest

from datos_editor import pagina
from nucleo.rutas import del_manifest


def _datos_del_js(texto):
    """El objeto que `editor-datos.js` asigna a `window.DATOS_EDITOR`."""
    return json.loads(re.search(r"window\.DATOS_EDITOR = (.*);\s*$", texto, re.S).group(1))


def test_los_datos_de_la_pagina_estan_al_dia():
    assert editor_datos.main(["--comprobar"]) == 0


def test_la_pagina_enlaza_sus_datos():
    assert pagina.ENLACE in pagina.PAGINA.read_text(encoding="utf-8")
    assert pagina.DATOS_JS.parent.name == "generados" and pagina.DATOS_JS.is_file()


def test_las_paletas_de_la_pagina_son_las_legibles_del_catalogo():
    d = _datos_del_js(pagina.DATOS_JS.read_text(encoding="utf-8"))
    assert set(d["paletas"]) == set(datos_editor.PALETAS_EDITOR)
    for nombre, p in d["paletas"].items():
        legible = plantillas.paleta_legible(nombre)
        assert {k: p[c] for k, c in datos_editor.CLAVES.items()} == {k: legible[k] for k in datos_editor.CLAVES}
    assert d["franja"] == {"x0": 16, "y0": 440, "x1": 184, "y1": 860} and (d["ancho"], d["alto"]) == (200, 1400)


def test_unos_datos_desactualizados_se_detectan(tmp_path, monkeypatch):
    copia = tmp_path / "editor-datos.js"
    shutil.copy(pagina.DATOS_JS, copia)
    copia.write_text(copia.read_text(encoding="utf-8").replace('"minContraste": 4.5', '"minContraste": 3'), encoding="utf-8")
    monkeypatch.setattr(pagina, "DATOS_JS", copia)
    assert editor_datos.main(["--comprobar"]) == 1
    assert editor_datos.main([]) == 0 and editor_datos.main(["--comprobar"]) == 0


def test_una_pagina_sin_el_enlace_a_los_datos_se_detecta(tmp_path, monkeypatch):
    copia = tmp_path / "index.html"
    copia.write_text(pagina.PAGINA.read_text(encoding="utf-8").replace(pagina.ENLACE, ""), encoding="utf-8")
    monkeypatch.setattr(pagina, "PAGINA", copia)
    assert editor_datos.main(["--comprobar"]) == 1
    with pytest.raises(ValueError):
        pagina.pagina_autocontenida(copia.read_text(encoding="utf-8"), "")


def test_la_pagina_autocontenida_lleva_los_datos_dentro(tmp_path, monkeypatch):
    monkeypatch.setattr(pagina, "PAQUETE", tmp_path / "editor")
    assert editor_datos.main(["--empaquetar"]) == 0
    texto = (tmp_path / "editor" / "index.html").read_text(encoding="utf-8")
    assert texto.startswith("<!DOCTYPE html>") and pagina.ENLACE not in texto
    assert 'src="' not in texto and 'href="editor.css"' not in texto and "<style>" in texto and "function render()" in texto and "js/" not in texto
    assert _datos_del_js(re.search(r"<script>\n(// Generado.*?)</script>", texto, re.S).group(1)) == datos_editor.datos()


@pytest.mark.skipif(shutil.which("node") is None, reason="hace falta node")
def test_los_scripts_de_la_pagina_y_de_sus_datos_tienen_sintaxis_valida(tmp_path):
    for archivo in (*sorted((pagina.PAGINA.parent / "js").glob("*.js")), pagina.DATOS_JS):
        r = subprocess.run(["node", "--check", str(archivo)], capture_output=True, text=True)
        assert r.returncode == 0, r.stderr


def test_el_catalogo_de_la_pagina_son_las_piezas_del_manifest():
    cat = datos_editor.catalogo()
    manifiesto = del_manifest()["entradas"]
    assert [p[0] for p in cat["piezas"]] == [e["id"] for e in manifiesto] and len(cat["piezas"]) == 2000
    assert len(cat["movs"]) == 15
    for p in cat["piezas"]:
        autor = cat["autores"][p[1]]
        assert p[0].startswith(autor["m"] + "-" + autor["id"] + "-")
    datos = datos_editor.datos()
    assert {p[3] for p in cat["piezas"]} <= set(datos["paletas"]) | set(datos["paletasCatalogo"])


def test_cada_plantilla_lleva_su_genero():
    cat = datos_editor.catalogo()
    assert [g["id"] for g in cat["generos"]] == ["poesia", "epica", "narrativa", "teatro", "ensayo"]
    assert all(0 <= p[6] < len(cat["generos"]) for p in cat["piezas"])
    assert len({p[6] for p in cat["piezas"]}) == len(cat["generos"])  # los cinco géneros aparecen
