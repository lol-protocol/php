"""Recetas: tamaño, imagen de fondo, contraste del texto y plantillas."""
import io

from PIL import Image

import editor
import modelo
import pytest
from qa import MIN_CONTRASTE_TEXTO

from apoyo_editor import MANIFIESTO, PIEZAS, bytes_de_imagen, foto_de_prueba, receta_de_prueba


def test_receta_generada_y_plantilla_tienen_el_tamano_del_catalogo():
    gen = receta_de_prueba({"tipo": "generado", "paleta": "noche", "arquetipo": "colinas", "motivo": "luna", "semilla": 5},
                  {"frase": "Lee despacio.", "autor": "Yo"})
    pla = receta_de_prueba({"tipo": "plantilla", "pieza": "romanticismo-becquer-01"})
    for d in (gen, pla):
        assert modelo.validar_diseno(d, PIEZAS) == []
        img, _ = editor.renderizar_receta(d["receta"], MANIFIESTO, usuario="u1")
        assert img.size == (200, 1400)
    img, info = editor.renderizar_receta(gen["receta"], MANIFIESTO, usuario="u1", densidad=2)
    assert img.size == (400, 2800) and info["contraste"] >= MIN_CONTRASTE_TEXTO
    assert editor.renderizar_receta(gen["receta"], MANIFIESTO, usuario="u1")[0].tobytes() == editor.renderizar_receta(gen["receta"], MANIFIESTO, usuario="u1")[0].tobytes()


def test_valores_desconocidos_se_rechazan():
    for fondo in ({"tipo": "generado", "paleta": "nope", "arquetipo": "colinas"},
                  {"tipo": "generado", "paleta": "noche", "arquetipo": "nope"},
                  {"tipo": "generado", "paleta": "noche", "arquetipo": "colinas", "motivo": "nope"},
                  {"tipo": "plantilla", "pieza": "no-existe-01"}):
        with pytest.raises(editor.ErrorEditor):
            editor.renderizar_receta({"fondo": fondo}, MANIFIESTO, usuario="u1")


def test_receta_con_imagen_recorta_y_garantiza_contraste(tmp_path):
    a = editor.AlmacenSubidas(tmp_path)
    # gris medio: ningún tono de texto llega a 4,5:1 sin velo
    ident = a.guardar("u1", bytes_de_imagen(foto_de_prueba((128, 128, 128), (700, 2400)), "PNG"))
    receta = {"fondo": {"tipo": "imagen", "imagen": ident, "recorte": {"x": 50, "y": 100, "ancho": 300, "alto": 2100}},
              "texto": {"frase": "Todo lo sólido se desvanece.", "autor": "Marx", "tono": "claro"}}
    img, info = editor.renderizar_receta(receta, MANIFIESTO, almacen=a, usuario="u1")
    assert img.size == (200, 1400) and info["velo"] > 0 and info["contraste"] >= MIN_CONTRASTE_TEXTO
    receta["fondo"]["recorte"]["alto"] = 1000
    with pytest.raises(editor.ErrorEditor, match="1:7"):
        editor.renderizar_receta(receta, MANIFIESTO, almacen=a, usuario="u1")
    receta["fondo"]["recorte"] = {"x": 600, "y": 0, "ancho": 300, "alto": 2100}
    with pytest.raises(editor.ErrorEditor, match="sale"):
        editor.renderizar_receta(receta, MANIFIESTO, almacen=a, usuario="u1")
    receta["fondo"]["recorte"] = {"x": 50, "y": 100, "ancho": 300, "alto": 2100}
    with pytest.raises(editor.ErrorEditor):
        editor.renderizar_receta(receta, MANIFIESTO, almacen=a, usuario="otro")  # imagen ajena


def test_salida_jpeg_sin_metadatos():
    img, _ = editor.renderizar_receta({"fondo": {"tipo": "generado", "paleta": "noche", "arquetipo": "colinas"}}, MANIFIESTO, usuario="u1")
    j = Image.open(io.BytesIO(editor.a_jpeg(img)))
    assert j.format == "JPEG" and not j.info.get("exif")


def test_texto_ilegible_se_rechaza_en_vez_de_pintarse():
    gen = {"fondo": {"tipo": "generado", "paleta": "noche", "arquetipo": "colinas"},
           "texto": {"frase": "Hola", "autor": "Yo", "tono": "oscuro"}}  # oscuro sobre noche: se resuelve con el otro tono
    _, info = editor.renderizar_receta(gen, MANIFIESTO, usuario="u1")
    assert info["contraste"] >= MIN_CONTRASTE_TEXTO
    largo = {"fondo": gen["fondo"], "texto": {"frase": "palabra " * 80, "autor": "Yo"}}
    with pytest.raises(editor.ErrorEditor, match="larga"):
        editor.renderizar_receta(largo, MANIFIESTO, usuario="u1")


def test_recorte_se_mide_sobre_la_imagen_guardada(tmp_path):
    a = editor.AlmacenSubidas(tmp_path)
    ident = a.guardar("u1", bytes_de_imagen(foto_de_prueba((200, 50, 50), (3000, 7000)), "PNG"))
    assert max(a.dimensiones(ident, "u1")) == 4000  # reducida: los recortes usan estas medidas


def test_cada_movimiento_tiene_plantillas_que_se_dibujan():
    vistos = {}
    for e in MANIFIESTO["entradas"]:
        vistos.setdefault(e["movimiento"], e["id"])  # la primera de cada movimiento
    assert len(vistos) == 15
    for ident in vistos.values():
        d = {"id": "usr:" + "cd" * 16, "origen": "usuario", "version": 1, "propietario": "u1", "creado": "2026-10-18T09:30:00Z",
             "receta": {"fondo": {"tipo": "plantilla", "pieza": ident}}}
        assert modelo.validar_diseno(d, PIEZAS) == [], ident
        img, _ = editor.renderizar_receta(d["receta"], MANIFIESTO, usuario="u1")
        assert img.size == (200, 1400), ident
