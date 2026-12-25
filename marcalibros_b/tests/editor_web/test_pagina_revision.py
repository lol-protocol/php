"""La página de revisión del catálogo: un solo archivo, con las 2000 piezas y todas las marcas."""
import json
import re
import shutil
import subprocess

import pytest

from nucleo.rutas import del_catalogo, entradas_del_manifest, taxonomia
from pagina_revision import datos, ids_por_movimiento, pagina_con_datos
from pagina_revision.pagina import WEB


def test_los_datos_llevan_cada_pieza_en_su_lugar_de_la_hoja():
    config = taxonomia()
    d = datos(config, del_catalogo("motivos.yaml"), entradas_del_manifest())
    ids = list(ids_por_movimiento(config).values())
    assert len(d["piezas"]) == 2000 and len(d["autores"]) == 200
    assert all(ids[p["s"][0]][p["s"][1]] == p["id"] for p in d["piezas"])


def test_la_pagina_es_un_solo_archivo_y_un_titulo_no_puede_cerrar_el_script():
    html = pagina_con_datos({"t": "</script><b>"})
    assert not re.search(r'src="|href="[\w-]+\.css"', html) and "function pintar()" in html
    assert html.startswith("<!DOCTYPE html>") and "[hidden] { display: none !important; }" in html
    crudo = re.search(r"const DATOS = (.*?);</script>", html)[1]
    assert "<" not in crudo and json.loads(crudo) == {"t": "</script><b>"}


@pytest.mark.skipif(shutil.which("node") is None, reason="hace falta node")
def test_se_leen_las_marcas_de_las_2000_piezas_aunque_una_consulta_de_mil():
    """Una base de datos falsa que, como la del Artifact, no da más de 1000 documentos por consulta."""
    guion = """
const window = {}, avisos = [], mostrarAviso = t => avisos.push(t);
const docs = Array.from({ length: 2000 }, (_, i) => ({ id: "p" + i, data: () => ({ fecha: String(i).padStart(4, "0") }) }));
const db = { collection: () => ({ orderBy: (campo, orden) => ({ limit: n => ({ onSnapshot: f => {
  const l = [...docs].sort((a, b) => (orden === "asc" ? 1 : -1) * a.data()[campo].localeCompare(b.data()[campo]));
  f({ docs: l.slice(0, Math.min(n, 1000)) }); } }) }) }) };
""" + (WEB / "js" / "marcas.js").read_text(encoding="utf-8") + """
let marcas; escuchar(db, "revision", m => { marcas = m; }, () => {}); console.log(Object.keys(marcas).length);"""
    r = subprocess.run(["node", "-"], input=guion, capture_output=True, text=True, check=False)
    assert r.returncode == 0 and r.stdout.strip() == "2000", r.stderr
