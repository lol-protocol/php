"""Verificación manual de Gutenberg: lista, validación de filas y edición de la taxonomía."""
import csv
import shutil

import yaml

import gutenberg_manual as gm
from csv_gutenberg.lista import CAMPOS

from nucleo.rutas import CATALOGO, taxonomia

CONFIG = taxonomia()


def _csv(tmp_path, filas):
    ruta = tmp_path / "r.csv"
    with open(ruta, "w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, CAMPOS)
        w.writeheader()
        w.writerows(filas)
    return ruta


def _fila(**kw):
    base = {"pieza": "", "autor": "", "obra": "", "buscar": "", "estado": "", "id": ""}
    base.update(kw)
    return base


def test_lista_tiene_una_fila_por_autor_y_por_obra():
    f = gm.filas(CONFIG)
    obras = sum(len(a.get("obras", [])) for m in CONFIG["movimientos"] for a in m["autores"])
    autores = sum(len(m["autores"]) for m in CONFIG["movimientos"])
    assert len(f) == obras + autores and obras == 2000
    assert all(r["buscar"].startswith("https://www.gutenberg.org/ebooks/search/?query=") for r in f)


def test_aplica_a_una_obra_y_a_un_autor_sin_tocar_lo_demas(tmp_path):
    tax = tmp_path / "taxonomia.yaml"
    shutil.copy(CATALOGO / "taxonomia.yaml", tax)
    antes = tax.read_text(encoding="utf-8")
    r = _csv(tmp_path, [_fila(pieza="romanticismo-becquer-02", estado="verificado", id="12345"),
                        _fila(autor="realismo-magico/rulfo", estado="no_disponible"),
                        _fila(pieza="gotico-stoker-01")])  # sin estado: no se toca
    assert gm.aplicar(r, tax) == []
    nuevo = yaml.safe_load(tax.read_text(encoding="utf-8"))
    mov = {m["id"]: m for m in nuevo["movimientos"]}
    assert mov["romanticismo"]["autores"][0]["obras"][1]["gutenberg"] == {"id": 12345, "estado": "verificado"}
    rulfo = next(a for a in mov["realismo-magico"]["autores"] if a["id"] == "rulfo")
    assert rulfo["gutenberg_autor"] == {"id": None, "estado": "no_disponible"}
    # solo cambian esos dos bloques
    d = [(a, b) for a, b in zip(antes.split("\n"), tax.read_text(encoding="utf-8").split("\n")) if a != b]
    assert len(d) == 3  # id y estado de la obra, estado del autor
    orig = yaml.safe_load(antes)
    nuevo["movimientos"][0]["autores"][0]["obras"][1]["gutenberg"] = {"id": None, "estado": "sin_verificar"}
    rulfo["gutenberg_autor"] = {"id": None, "estado": "sin_verificar"}
    assert nuevo == orig


def test_filas_invalidas_se_rechazan_y_no_escriben(tmp_path):
    tax = tmp_path / "taxonomia.yaml"
    shutil.copy(CATALOGO / "taxonomia.yaml", tax)
    antes = tax.read_text(encoding="utf-8")
    for fila in (_fila(pieza="romanticismo-becquer-02", estado="verificado"),  # sin id
                 _fila(pieza="romanticismo-becquer-02", estado="verificado", id="abc"),
                 _fila(pieza="romanticismo-becquer-02", estado="no_disponible", id="1"),
                 _fila(pieza="romanticismo-becquer-02", estado="quizá"),
                 _fila(pieza="no-existe-01", estado="no_disponible"),
                 _fila(autor="x/y", estado="no_disponible")):
        assert gm.aplicar(_csv(tmp_path, [fila]), tax), fila
    assert tax.read_text(encoding="utf-8") == antes


def test_el_error_dice_la_fila_real_del_csv_y_se_acepta_el_bom_de_excel(tmp_path):
    ruta = _csv(tmp_path, [_fila(pieza="gotico-stoker-01"), _fila(pieza="no-existe-01", estado="no_disponible")])
    ruta.write_text(ruta.read_text(encoding="utf-8"), encoding="utf-8-sig")
    assert gm.aplicar(ruta, escribir=False) == ["fila 3 (no-existe-01): pieza desconocida"]


def test_se_acepta_el_punto_y_coma_de_excel_y_un_csv_sin_columnas_se_explica(tmp_path):
    ruta = _csv(tmp_path, [_fila(pieza="no-existe-01", estado="no_disponible")])
    ruta.write_text(ruta.read_text(encoding="utf-8").replace(",", ";"), encoding="utf-8-sig")
    assert gm.aplicar(ruta, escribir=False) == ["fila 2 (no-existe-01): pieza desconocida"]
    ruta.write_text("pieza,autor,obra,estado,id\ngotico-stoker-01\n", encoding="utf-8")  # fila a medias: sin estado
    assert gm.aplicar(ruta, escribir=False) == []
    ruta.write_text("pieza,autor\nx,y\n", encoding="utf-8")
    assert gm.aplicar(ruta, escribir=False) == ["al CSV le faltan las columnas estado, id"]
