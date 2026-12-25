"""Lo que se comprueba en vista.html, por tema. Cada función recibe la página, el manejador y lo esperado."""
from listado.sugerencias.modelos import PUNTAJE_LIBERTAD
from listado.tablas.escenarios import ESCENARIOS_POS, sin_corpus
from pruebas.navegador.esperados import plano


def comprobar_carga(pagina, v, e, exigir):
    """La tabla completa, el mapa dibujado, el resumen y las regiones."""
    exigir(pagina.locator("main #tabla").count() == 1, "la tabla no está dentro de <main>")
    titulos = v.titulos()
    exigir("Democracia (EIU)" in titulos, f"la democracia solo se ve en el mapa: {titulos}")
    total = e["total"]
    exigir(v.filas() == total, f"la tabla tiene {v.filas()} filas, se esperaban {total}")
    exigir(pagina.inner_text("#cuenta") == f"{total} de {total}", f"cuenta: {pagina.inner_text('#cuenta')!r}")
    formas = pagina.eval_on_selector_all("[data-codigo]", "els => new Set(els.filter(e => e.closest('svg'))"
                                         ".map(e => e.dataset.codigo)).size")
    exigir(formas >= e["en_mapa"], f"el mapa tiene {formas} países, se esperaban {e['en_mapa']} o más")
    sin_ver = pagina.evaluate("""() => {
        const marcas = [...document.querySelectorAll("#svg .marca")];
        const centro = (m) => [Number(m.getAttribute("cx")), Number(m.getAttribute("cy"))];
        const pisa = (a, b) => Math.hypot(centro(a)[0] - centro(b)[0], centro(a)[1] - centro(b)[1]) < 6;
        const pisados = marcas.filter((a) => marcas.some((b) => a !== b && pisa(a, b))).map((m) => m.dataset.codigo);
        return [...(marcas.some((m) => m.dataset.codigo === "CV") ? [] : ["CV"]), ...pisados];
    }""")
    exigir(not sin_ver, f"países chicos sin punto en el mapa o con el punto tapado por otro: {sin_ver}")
    regiones = pagina.eval_on_selector_all("#region option", "os => os.slice(1).map(o => o.value)")
    exigir(sorted(regiones) == e["regiones"], f"regiones del filtro: {regiones}")
    exigir(f"{e['excluidos_gen'][0]} excluidos" in v.resumen(), f"resumen de genealogía: {v.resumen()!r}")


def comprobar_cifras(pagina, v, e, exigir):
    """La población con los mismos decimales que paises.csv, y ningún país con 0 nacidos."""
    titulos = v.titulos()
    columna = {t.split(" ")[0]: i for i, t in enumerate(titulos)}
    codigos = v.codigos()
    vista = {c: t.replace(".", "").replace(",", ".") for c, t in zip(codigos, v.columna(columna["Población"]))}
    distintas = [(c, vista[c], p) for c, p in e["poblacion"].items() if vista[c] != p]
    exigir(not distintas, f"población distinta de paises.csv en {len(distintas)}: {distintas[:3]}")
    ceros = [c for c, t in zip(codigos, v.columna(columna["Nacidos"])) if not t.strip("0,")]
    exigir(not ceros, f"países con 0 nacidos en la historia: {ceros}")


def comprobar_orden(pagina, v, e, exigir):
    """El orden por defecto y por país."""
    # Orden por defecto: prioridad de mayor a menor, los excluidos al final.
    prioridades = [int(t) if t.isdigit() else -1 for t in v.columna(-2)]
    exigir(prioridades == sorted(prioridades, reverse=True), "la tabla no empieza ordenada por prioridad")
    # Orden por país: alfabético sin tener en cuenta los acentos; un segundo clic lo invierte.
    v.ordenar_por("pais")
    nombres = v.nombres()
    exigir(nombres == sorted(nombres, key=plano), f"orden por país: {nombres[:5]}…")
    v.ordenar_por("pais")
    exigir(v.nombres() == list(reversed(nombres)), "el segundo clic en «País» no invierte el orden")
    # Con teclado: al ordenar se rehace el encabezado, y el foco debe seguir en el mismo botón.
    pagina.focus(v.boton("idh"))
    pagina.keyboard.press("Enter")
    foco = pagina.evaluate("document.activeElement.dataset.clave || document.activeElement.tagName")
    exigir(foco == "idh", f"tras ordenar con el teclado, el foco queda en {foco}")
    # Libertad: por su escala, no por el alfabeto; los países sin dato, al final.
    v.ordenar_por("fh")
    columna = v.titulos().index("Libertad (FH)")
    estatus = list(dict.fromkeys(v.columna(columna)))
    escala = sorted(PUNTAJE_LIBERTAD, key=PUNTAJE_LIBERTAD.get, reverse=True)
    exigir(estatus == [*escala, "—"], f"orden por libertad: {estatus}")
    # Las celdas vacías («—»), al final en los dos sentidos de cualquier columna; en Prioridad son los excluidos.
    for i, clave in enumerate(pagina.eval_on_selector_all("#tabla thead button", "bs => bs.map(b => b.dataset.clave)")):
        for sentido in ("primer", "segundo"):
            v.ordenar_por(clave)
            vacias = [t == "—" for t in v.columna(i)]
            exigir(vacias == sorted(vacias), f"{sentido} clic en «{clave}»: hay celdas vacías antes que datos")


def comprobar_busqueda_y_region(pagina, v, e, exigir):
    """La búsqueda sin acentos y el filtro de región."""
    # Búsqueda sin acentos ni mayúsculas.
    v.escribir("#buscar", "PERU")
    exigir("PE" in v.codigos(), "buscar «PERU» no encuentra Perú")
    v.escribir("#buscar", "catalan")
    exigir("AD" in v.codigos(), "buscar «catalan» no encuentra Andorra (por su lengua)")
    for modo in ("pos", "gen"):  # solo en lo que se ve: el comentario del otro índice no cuenta
        v.modo(modo)
        v.escribir("#buscar", "alfabetizacion")
        notas = pagina.locator("#tabla tbody .nota").all_text_contents()
        exigir(v.filas() == sum("alfabetizacion" in plano(t) for t in notas),
               f"[{modo}] buscar «alfabetizacion» da {v.filas()} países que no la muestran")
    v.escribir("#buscar", "zzzz")
    exigir(v.filas() == 0, "una búsqueda sin resultados deja filas")
    exigir(pagina.is_visible("#sin-resultados"), "una búsqueda sin resultados no lo dice")
    exigir(pagina.get_attribute("#cuenta", "role") == "status", "un lector de pantalla no anuncia la cuenta de países")
    v.escribir("#buscar", "")
    exigir(not pagina.is_visible("#sin-resultados"), "el aviso de sin resultados se queda al borrar la búsqueda")

    v.region("Europa")
    regiones_filas = v.columna(1)
    exigir(regiones_filas and set(regiones_filas) == {"Europa"}, f"filtro de región: {set(regiones_filas)}")
    pagina.wait_for_timeout(300)  # la transición de la opacidad
    vivos = set(pagina.eval_on_selector_all(
        "svg [data-codigo]", "els => els.filter(e => getComputedStyle(e).opacity === '1').map(e => e.dataset.codigo)"))
    sobran = sorted(vivos - set(v.codigos()))
    exigir(not sobran, f"el mapa no apaga países fuera del filtro: {sobran[:5]}")
    v.region("")


def comprobar_escenarios(pagina, v, e, exigir):
    """Excluidos y escenarios, en los dos modos."""
    total = e["total"]
    for modo, excluidos, desvios in (("gen", e["excluidos_gen"], e["desvios_gen"]),
                                     ("pos", e["excluidos_pos"], e["desvios_pos"])):
        v.modo(modo)
        opciones = pagina.locator("#escenario option").count()
        exigir(opciones == len(excluidos), f"[{modo}] el selector tiene {opciones} escenarios")
        for i, n in enumerate(excluidos):
            v.escenario(i)
            v.marcar("#ver-excluidos", False)
            exigir(v.filas() == total - n, f"[{modo}] escenario {i}: {v.filas()} filas sin excluidos, "
                                            f"se esperaban {total - n}")
            exigir(f"{n} excluidos" in v.resumen(), f"[{modo}] escenario {i}: resumen {v.resumen()!r}")
            v.marcar("#ver-excluidos", True)
        v.escenario(0)
        v.marcar("#solo-desvios", True)
        exigir(v.filas() == desvios, f"[{modo}] «Solo ≠ datos» muestra {v.filas()}, se esperaban {desvios}")
        avisos = pagina.locator("#tabla tbody .aviso").count()
        exigir(avisos == desvios, f"[{modo}] hay {avisos} marcas «≠ datos», se esperaban {desvios}")
        v.marcar("#solo-desvios", False)
    v.modo("pos")
    titulos = v.titulos()
    exigir("Lengua local" in titulos, f"el modo POS no muestra la lengua local: {titulos}")


def comprobar_textos_del_escenario(pagina, v, e, exigir):
    """La fórmula del tooltip y la regla de la bajada solo se muestran en el escenario al que corresponden."""
    v.restablecer()
    for modo in ("gen", "pos"):
        v.modo(modo)
        for i, nombre in enumerate(pagina.locator("#escenario option").all_text_contents()):
            v.escenario(i)
            bajada = pagina.inner_text("#bajada")
            exigir(("Se excluye" in bajada) == (i == 0), f"[{modo}] escenario {i}: regla de la bajada: {bajada!r}")
            exigir(i == 0 or nombre in bajada, f"[{modo}] escenario {i}: la bajada no lo nombra: {bajada!r}")
            v.tocar("ES")
            indice = pagina.locator("#tip dd").first.text_content()
            exigir(("×" in indice) == (i == 0), f"[{modo}] escenario {i}: fórmula del tooltip: {indice!r}")
            pagina.click("h1")


def comprobar_motivo(pagina, v, e, exigir):
    """El motivo de exclusión de POS nombra el IO solo en los escenarios que lo miran."""
    v.restablecer()
    v.modo("pos")
    for i, regla in enumerate(ESCENARIOS_POS):
        v.escenario(i)
        motivos = pagina.locator("#tabla .excl").all_text_contents()
        con_io = [" e IO " in t for t in motivos]
        exigir(motivos and set(con_io) == {regla.excluido is not sin_corpus}, f"escenario {i}: motivos {set(motivos)}")


def comprobar_encabezado_fijo(pagina, v, e, exigir):
    """Al bajar por la tabla, el encabezado sigue a la vista; al ordenar, se vuelve al principio."""
    v.restablecer()
    caja = pagina.locator(".tabla")
    caja.evaluate("c => { c.scrollTop = 3000; }")
    bajado, distancia = caja.evaluate("c => [c.scrollTop, c.querySelector('th').getBoundingClientRect().top "
                                      "- c.getBoundingClientRect().top]")
    exigir(bajado > 0 and abs(distancia) <= 2, f"el encabezado no queda fijo: bajó {bajado} px y está a {distancia}")
    v.ordenar_por("pais")
    exigir(caja.evaluate("c => c.scrollTop") == 0, "al ordenar, la tabla no vuelve al principio")


def comprobar_tooltip(pagina, v, e, exigir):
    """El tooltip del mapa y que la página no se desplace a lo ancho."""
    # Tooltip: al tocar un país en el mapa se fija y muestra la banda de nacidos; un clic afuera lo cierra.
    v.restablecer()
    v.tocar("MX")
    texto = pagina.inner_text("#tip") if pagina.is_visible("#tip") else ""
    exigir("México" in texto, "el tooltip no se abre al tocar México en el mapa")
    exigir("Nacidos en la historia" in texto and "–" in texto, f"el tooltip no muestra la banda: {texto!r}")
    pagina.click("h1")
    exigir(not pagina.is_visible("#tip"), "el tooltip no se cierra con un clic afuera")
    v.tocar("MX")
    pagina.keyboard.press("Escape")
    exigir(not pagina.is_visible("#tip"), "el tooltip no se cierra con Escape")

    # Sin desplazamiento horizontal de la página (la tabla se desplaza dentro de su caja).
    # Al tamaño de la ventana y a 320 px, el móvil más angosto.
    ventana = pagina.viewport_size
    for modo in ("pos", "gen"):
        v.modo(modo)
        for px in (320, ventana["width"]):
            pagina.set_viewport_size({**ventana, "width": px})
            ancho = pagina.evaluate("document.documentElement.scrollWidth - document.documentElement.clientWidth")
            exigir(ancho <= 0, f"[{modo}] a {px} px, la página se desplaza {ancho} px a lo ancho")


def comprobar_volver_atras(pagina, v, e, exigir):
    """Al volver con «atrás», los datos son los de los controles que repone el navegador."""
    v.restablecer()
    v.modo("pos")
    v.escenario(1)
    v.escribir("#buscar", "PERU")
    antes = (v.resumen(), v.codigos())
    pagina.goto("about:blank")
    pagina.go_back()
    marcado = pagina.eval_on_selector('input[name="modo"]:checked', "e => e.value")
    exigir(marcado == "pos", f"el navegador no repuso el índice elegido, así que esto no prueba nada: {marcado}")
    exigir((v.resumen(), v.codigos()) == antes, f"al volver atrás se ve {v.resumen()!r}, y antes {antes[0]!r}")
