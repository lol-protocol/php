"""El prellenado del CSV de Gutenberg: solo con lo que Gutendex afirma."""
from apoyo_modelo import libro_de_prueba
from nucleo.rutas import CATALOGO, taxonomia


def test_prellenado_de_gutenberg_solo_con_lo_que_gutendex_afirma(tmp_path):
    import verificar_gutenberg
    config = taxonomia()
    poe = ("Poe, Edgar Allan", 1809, 1849)
    shelley = ("Shelley, Mary Wollstonecraft", 1797, 1851)
    respuestas = {
        "Edgar Allan Poe": [libro_de_prueba(2147, "The Raven", *poe, descargas=500), libro_de_prueba(17192, "The Raven", *poe, descargas=900),
                            libro_de_prueba(1065, "The Black Cat", *poe),
                            libro_de_prueba(99, "Poe Studies", "Smith, Jane", 1900, 1990)],  # otro autor: se descarta
        "Mary Shelley": [libro_de_prueba(84, "Frankenstein; Or, The Modern Prometheus", *shelley, descargas=100),
                                        libro_de_prueba(85, "The Last Man", *shelley), libro_de_prueba(86, "The Last Man (illustrated)", *shelley)],
    }
    filas = {(f["pieza"] or f["autor"]): f for f in verificar_gutenberg.prellenar(config, buscar=lambda n: respuestas.get(n, []),
                                                                                  movimiento="romanticismo")}
    cuervo = filas["romanticismo-poe-01"]  # dos ediciones con el mismo título: la más descargada
    assert (cuervo["estado"], cuervo["id"]) == ("verificado", "17192") and "2 edición" in cuervo["nota"]
    assert filas["romanticismo-poe-05"]["id"] == "1065"
    assert filas["romanticismo-poe-02"]["estado"] == ""  # Annabel Lee: sin candidatos, en blanco
    # el filtro por movimiento deja fuera al resto
    assert filas["gotico-shelley-mary-01"]["estado"] == ""
    todas = verificar_gutenberg.prellenar(config, buscar=lambda n: respuestas.get(n, []), movimiento="gotico")
    f = {(x["pieza"] or x["autor"]): x for x in todas}
    assert f["gotico-shelley-mary-01"]["id"] == "84"
    assert f["gotico-shelley-mary-02"]["id"] == "84" and "tema de" in f["gotico-shelley-mary-02"]["nota"]  # tema «de» Frankenstein
    assert f["gotico-shelley-mary-06"]["estado"] == ""  # «The Last Man» y su ilustrada: títulos distintos → ambiguo
    assert "ambiguo" in f["gotico-shelley-mary-06"]["nota"]
    # el CSV resultante lo acepta gutenberg_manual.aplicar
    import shutil
    import gutenberg_manual
    ruta = tmp_path / "pre.csv"
    verificar_gutenberg.escribir_csv(todas, ruta)
    tax = tmp_path / "taxonomia.yaml"
    shutil.copy(CATALOGO / "taxonomia.yaml", tax)
    assert gutenberg_manual.aplicar(ruta, tax) == []
    nueva = __import__("yaml").safe_load(tax.read_text(encoding="utf-8"))
    mary = next(a for m in nueva["movimientos"] if m["id"] == "gotico" for a in m["autores"] if a["id"] == "shelley-mary")
    assert mary["obras"][0]["gutenberg"] == {"id": 84, "estado": "verificado"}


def test_un_autor_vivo_o_reciente_sin_libros_queda_no_disponible():
    import verificar_gutenberg
    config = taxonomia()
    filas = {(f["pieza"] or f["autor"]): f for f in verificar_gutenberg.prellenar(config, buscar=lambda n: [])}
    assert filas["realismo-magico/rulfo"]["estado"] == "no_disponible" and "1986" in filas["realismo-magico/rulfo"]["nota"]
    assert filas["romanticismo/poe"]["estado"] == ""  # murió en 1849: que no haya resultados no basta para decir no_disponible


def test_un_titulo_con_barras_o_saltos_no_rompe_la_tabla_del_informe():
    from busqueda_gutenberg import fila_de_libro
    libro = {"id": 1, "title": "Rimas | Leyendas\r\nTomo I", "languages": ["es"], "authors": []}
    assert fila_de_libro(libro, {"id": "x", "obras": []}) == r"| 1 | Rimas \| Leyendas Tomo I | es |  |  |"
