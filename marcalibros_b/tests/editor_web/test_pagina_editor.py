"""La página del editor: sus datos al día, paletas, catálogo y género de cada plantilla."""
import json
import re
import shutil
import subprocess

import editor_datos
import plantillas
import pytest

from nucleo.rutas import del_manifest


def _datos_del_js(texto):
    """El objeto que `editor-datos.js` asigna a `window.DATOS_EDITOR`."""
    return json.loads(re.search(r"window\.DATOS_EDITOR = (.*);\s*$", texto, re.S).group(1))


def test_los_datos_de_la_pagina_estan_al_dia():
    assert editor_datos.main(["--comprobar"]) == 0


def test_la_pagina_enlaza_sus_datos():
    assert editor_datos.ENLACE in editor_datos.PAGINA.read_text(encoding="utf-8")
    assert editor_datos.DATOS_JS.parent.name == "generados" and editor_datos.DATOS_JS.is_file()


def test_las_paletas_de_la_pagina_son_las_legibles_del_catalogo():
    d = _datos_del_js(editor_datos.DATOS_JS.read_text(encoding="utf-8"))
    assert set(d["paletas"]) == set(editor_datos.PALETAS_EDITOR)
    for nombre, p in d["paletas"].items():
        legible = plantillas.paleta_legible(nombre)
        assert {k: p[c] for k, c in editor_datos.CLAVES.items()} == {k: legible[k] for k in editor_datos.CLAVES}
    assert d["franja"] == {"x0": 16, "y0": 440, "x1": 184, "y1": 860} and (d["ancho"], d["alto"]) == (200, 1400)


def test_unos_datos_desactualizados_se_detectan(tmp_path, monkeypatch):
    copia = tmp_path / "editor-datos.js"
    shutil.copy(editor_datos.DATOS_JS, copia)
    copia.write_text(copia.read_text(encoding="utf-8").replace('"minContraste": 4.5', '"minContraste": 3'), encoding="utf-8")
    monkeypatch.setattr(editor_datos, "DATOS_JS", copia)
    assert editor_datos.main(["--comprobar"]) == 1
    assert editor_datos.main([]) == 0 and editor_datos.main(["--comprobar"]) == 0


def test_una_pagina_sin_el_enlace_a_los_datos_se_detecta(tmp_path, monkeypatch):
    copia = tmp_path / "index.html"
    copia.write_text(editor_datos.PAGINA.read_text(encoding="utf-8").replace(editor_datos.ENLACE, ""), encoding="utf-8")
    monkeypatch.setattr(editor_datos, "PAGINA", copia)
    assert editor_datos.main(["--comprobar"]) == 1
    with pytest.raises(ValueError):
        editor_datos.pagina_autocontenida(copia.read_text(encoding="utf-8"), "")


def test_la_pagina_autocontenida_lleva_los_datos_dentro(tmp_path, monkeypatch):
    monkeypatch.setattr(editor_datos, "PAQUETE", tmp_path / "editor")
    assert editor_datos.main(["--empaquetar"]) == 0
    texto = (tmp_path / "editor" / "index.html").read_text(encoding="utf-8")
    assert texto.startswith("<!DOCTYPE html>") and editor_datos.ENLACE not in texto and "src=" not in texto.split("<style>")[0].replace("href", "")
    assert _datos_del_js(re.search(r"<script>\n(// Generado.*?)</script>", texto, re.S).group(1)) == editor_datos.datos()


@pytest.mark.skipif(shutil.which("node") is None, reason="hace falta node")
def test_los_scripts_de_la_pagina_y_de_sus_datos_tienen_sintaxis_valida(tmp_path):
    js = re.search(r"<script>(.*)</script>", editor_datos.PAGINA.read_text(encoding="utf-8"), re.S).group(1)
    (tmp_path / "pagina.js").write_text(js, encoding="utf-8")
    for archivo in (tmp_path / "pagina.js", editor_datos.DATOS_JS):
        r = subprocess.run(["node", "--check", str(archivo)], capture_output=True, text=True)
        assert r.returncode == 0, r.stderr


def test_el_catalogo_de_la_pagina_son_las_piezas_del_manifest():
    cat = editor_datos.catalogo()
    manifiesto = del_manifest()["entradas"]
    assert [p[0] for p in cat["piezas"]] == [e["id"] for e in manifiesto] and len(cat["piezas"]) == 2000
    assert len(cat["movs"]) == 15
    for p in cat["piezas"]:
        autor = cat["autores"][p[1]]
        assert p[0].startswith(autor["m"] + "-" + autor["id"] + "-")
    datos = editor_datos.datos()
    assert {p[3] for p in cat["piezas"]} <= set(datos["paletas"]) | set(datos["paletasCatalogo"])


def test_cada_plantilla_lleva_su_genero():
    cat = editor_datos.catalogo()
    assert [g["id"] for g in cat["generos"]] == ["poesia", "epica", "narrativa", "teatro", "ensayo"]
    assert all(0 <= p[6] < len(cat["generos"]) for p in cat["piezas"])
    assert len({p[6] for p in cat["piezas"]}) == len(cat["generos"])  # los cinco géneros aparecen
