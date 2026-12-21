"""Los sprites de las plantillas: rejilla, escenas en vectores y su fidelidad con la receta."""
import editor_datos
from datos_editor import miniaturas

from apoyo_editor_datos import escena_desde_compacta


def test_los_sprites_de_un_movimiento_tienen_el_tamano_de_la_rejilla(tmp_path, monkeypatch):
    from PIL import Image
    monkeypatch.setattr(miniaturas, "SPRITES", tmp_path / "plantillas")
    assert editor_datos.sprites(["romanticismo"]) == ["romanticismo"]
    ancho, alto = editor_datos.CELDA_REVISION
    hoja = Image.open(tmp_path / "plantillas" / "romanticismo.jpg")
    assert hoja.size == (editor_datos.COLUMNAS * ancho, 8 * alto)  # 150 piezas en filas de 20
    assert not (tmp_path / "plantillas" / "gotico.jpg").exists()


def test_las_escenas_compactas_dibujan_lo_mismo_que_la_receta():
    import json as _json
    import numpy as np
    import editor
    from nucleo import muestreo
    from nucleo.escena import ALTO, ANCHO
    manifiesto = {"entradas": editor_datos.manifiesto_del_editor()}
    x, y = np.meshgrid(np.arange(0, ANCHO, 4) + 0.5, np.arange(0, ALTO, 4) + 0.5)
    vistos = set()
    for e in manifiesto["entradas"]:
        if e["movimiento"] in vistos:
            continue
        vistos.add(e["movimiento"])
        esc = editor.fondo_de_pieza(e["id"], manifiesto)
        compacta = _json.loads(_json.dumps(editor_datos.escena_compacta(esc)))  # lo que viaja en el JSON
        a = muestreo.colores(esc, x.ravel(), y.ravel())
        b = muestreo.colores(escena_desde_compacta(compacta), x.ravel(), y.ravel())
        d = np.abs(a - b).max(axis=1)
        assert d.mean() < 1 and (d < 30).mean() > 0.995, (e["id"], d.mean())
    assert len(vistos) == 15


def test_los_sprites_traen_tambien_las_escenas_en_json(tmp_path, monkeypatch):
    import json as _json
    monkeypatch.setattr(miniaturas, "SPRITES", tmp_path / "plantillas")
    editor_datos.sprites(["romanticismo"])
    escenas = _json.loads((tmp_path / "plantillas" / "romanticismo.json").read_text(encoding="utf-8"))
    assert len(escenas) == 150 and all(e[0][0] == "g" for e in escenas)
