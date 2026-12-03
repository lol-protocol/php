#!/usr/bin/env python3
"""Valida paises.csv y paises_pos.csv y genera dos tablas ordenadas por prioridad.

Uso: python3 generar_tabla.py               valida y escribe las dos tablas y priorizacion.csv
     python3 generar_tabla.py --comprobar   valida y falla si las salidas no están al día (no escribe)
     (solo biblioteca estándar de Python 3)

Genealogía (paises.csv):      prioridad = IG x IO;  excluido si IO <= UMBRAL_GENEALOGIA
Etiquetador POS (paises_pos.csv): prioridad = IL x IP local;  excluido si IP local <= UMBRAL_POS e IO <= UMBRAL_GENEALOGIA
  IP debe ser el máximo de los niveles (niveles_lenguas.csv) de las lenguas de idioma_principal.
  IP local debe ser el nivel de la primera lengua listada (la lengua local).
  El nivel de cada lengua debe salir de sus palabras anotadas (nivel_por_palabras).
Topes por datos: IL no puede superar el de su alfabetización (TOPES_IL), ni IO el de sus usuarios
de internet (TOPE_IO_INTERNET).
"""
import json
import sys
from collections import Counter
from pathlib import Path
from comun import filas_csv
import exportes
from sugerencias import desvios_por_pais, sugerencias_md
from tabla_datos import COLUMNAS_FINAL, COLUMNAS_NIVELES, COLUMNAS_PAISES, COLUMNAS_POS, ESCALA, ESCALAS_PAISES, ESCALAS_POS, LIBERTADES, NUMERICAS_PAISES, RANGOS, TIPOS, UMBRAL_GENEALOGIA, UMBRAL_POS, anios_tipicos, errores_de, leer, nivel_por_palabras, prefijo_ip, tope_il
from tabla_formato import celda, clave_nombre, comprobar_o_escribir, numero, si_no, tabla_md, texto_csv
from tabla_informes import ESCENARIOS_GEN, ESCENARIOS_POS, README, escenarios_md, readme_con_resumen, resumen_md
from tabla_datos import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from tabla_formato import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)
from tabla_informes import *  # noqa: F401,F403  (re-exportado: las pruebas lo leen como g.nombre)


AQUI = Path(__file__).resolve().parent


PAISES = AQUI / "paises.csv"


POS = AQUI / "paises_pos.csv"


NIVELES = AQUI / "niveles_lenguas.csv"


SALIDA_GENEALOGIA = AQUI / "tabla_genealogia.md"


SALIDA_POS = AQUI / "tabla_pos.md"


SALIDA_FINAL = AQUI / "priorizacion.csv"


SALIDA_VISTA = AQUI / "vista.html"


SALIDA_ESCENARIOS = AQUI / "escenarios.md"


SALIDA_SUGERENCIAS = AQUI / "sugerencias_indices.md"


SALIDA_JSON = AQUI / "exportes" / "paises.json"


SALIDA_SQL = AQUI / "exportes" / "paises.sql"


PLANTILLA_VISTA = AQUI / "vista_plantilla.html"


# Donde vista_html() pone los datos, y donde empieza el cuerpo de la página en la plantilla.
MARCAS_PLANTILLA = ("/*DATOS*/null", "/*MAPA*/null", "/*ANIOS*/null", "/*ESCENARIOS*/null")


MARCA_PAGINA = '\n<div class="pagina">'


MAPA = AQUI / "mapa_paises.csv"




BANDA = AQUI / "poblacion_historica_detalle.csv"


TOPE_IO_INTERNET = (60, 3)  # con menos del 60 % de usuarios de internet, IO como máximo 3


def vista_html(registros, anios, documento=True):
    """La vista web: la plantilla con los datos y el mapa. documento=False da el fragmento sin
    <!doctype>, <head> ni <body>, para publicarlo donde se agregan solos.

    Cada registro trae el puntaje y la exclusión de cada escenario (eg, ep) y los índices que se
    apartan de los datos (sg): la vista no repite esas reglas en JavaScript."""
    mapa = [[fila["codigo"], fila["trazado"], float(fila["x"]), float(fila["y"])] for fila in filas_csv(MAPA)]

    def a_json(valor):  # "</" no puede aparecer dentro de <script>
        return json.dumps(valor, ensure_ascii=False, separators=(",", ":")).replace("</", "<\\/")

    texto = PLANTILLA_VISTA.read_text(encoding="utf-8")
    # Una marca que falta no daría error al reemplazar: la vista saldría con «null» donde van los datos.
    faltan = [marca for marca in (*MARCAS_PLANTILLA, MARCA_PAGINA) if marca not in texto]
    if faltan:
        sys.exit(f"{PLANTILLA_VISTA.name} no tiene las marcas {faltan}: vista.html saldría sin datos")
    texto = (texto.replace("/*DATOS*/null", a_json(registros)).replace("/*MAPA*/null", a_json(mapa))
             .replace("/*ANIOS*/null", a_json(anios))
             .replace("/*ESCENARIOS*/null", a_json({"gen": [n for n, _, _ in ESCENARIOS_GEN],
                                                    "pos": [n for n, _, _ in ESCENARIOS_POS]})))
    if not documento:
        return texto
    cabeza, cuerpo = texto.split(MARCA_PAGINA, 1)
    return ('<!doctype html>\n<html lang="es">\n<head>\n<meta charset="utf-8">\n'
            '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">\n'
            + cabeza + "\n</head>\n<body>\n<div class=\"pagina\">" + cuerpo + "</body>\n</html>\n")


def main(comprobar=False):
    paises = leer(PAISES, COLUMNAS_PAISES)
    pos = leer(POS, COLUMNAS_POS)

    errores = []
    for linea, f in paises:
        errores += errores_de("paises.csv", linea, f, ESCALAS_PAISES, NUMERICAS_PAISES)
        if f.get("tipo") not in TIPOS:
            errores.append(f"paises.csv línea {linea} ({f.get('codigo')}): tipo '{f.get('tipo')}' no válido")
        if f.get("libertad_fh") not in LIBERTADES:
            errores.append(f"paises.csv línea {linea} ({f.get('codigo')}): libertad_fh "
                           f"'{f.get('libertad_fh')}' no válida")
        for campo, (minimo, maximo) in RANGOS.items():
            valor = f.get(campo) or ""
            try:
                fuera = valor and not minimo <= float(valor) <= maximo
            except ValueError:
                fuera = False  # ya lo informa errores_de
            if fuera:
                errores.append(f"paises.csv línea {linea} ({f['codigo']}): {campo} fuera de "
                               f"{minimo}–{maximo}: {valor}")
    lenguas = {f["lengua"]: f for _, f in leer(NIVELES, COLUMNAS_NIVELES)}
    for lengua, f in lenguas.items():
        try:
            palabras, _ = int(f["palabras_anotadas"]), int(f["treebanks_ud"])
            float(f["paginas_web_pct"] or 0)
        except ValueError:
            errores.append(f"niveles_lenguas.csv ({lengua}): columnas numéricas no válidas")
            continue
        if f["nivel"] != str(nivel_por_palabras(palabras)):
            errores.append(f"niveles_lenguas.csv ({lengua}): nivel {f['nivel']} debería ser "
                           f"{nivel_por_palabras(palabras)} ({palabras} palabras anotadas)")
    niveles = {l: int(f["nivel"]) for l, f in lenguas.items() if f["nivel"] in ESCALA}
    for linea, f in pos:
        errores += errores_de("paises_pos.csv", linea, f, ESCALAS_POS, [])
        langs = [l.strip() for l in f["idioma_principal"].split(";")]
        sin_nivel = [l for l in langs if l not in niveles]
        if sin_nivel:
            errores.append(f"paises_pos.csv línea {linea} ({f['codigo']}): "
                           f"lenguas sin nivel en niveles_lenguas.csv: {sin_nivel}")
        elif f["indice_pos"] in ESCALA:
            esperado = max(niveles[l] for l in langs)
            if int(f["indice_pos"]) != esperado:
                errores.append(f"paises_pos.csv línea {linea} ({f['codigo']}): "
                               f"IP {f['indice_pos']} debería ser {esperado} (máximo de sus lenguas)")
            local = niveles[langs[0]]
            if f["indice_pos_local"] in ESCALA and int(f["indice_pos_local"]) != local:
                errores.append(f"paises_pos.csv línea {linea} ({f['codigo']}): IP local "
                               f"{f['indice_pos_local']} debería ser {local} (nivel de «{langs[0]}»)")
            prefijo, comentario = prefijo_ip(langs, niveles), f["comentarios_pos"]
            if prefijo and not comentario.startswith(prefijo):
                errores.append(f"paises_pos.csv línea {linea} ({f['codigo']}): el comentario debe "
                               f"empezar por «{prefijo}»")
            elif not prefijo and comentario.startswith("IP por"):
                errores.append(f"paises_pos.csv línea {linea} ({f['codigo']}): el comentario no debe "
                               "empezar por «IP por»: el IP sale de la lengua local")

    codigos_paises = [f["codigo"] for _, f in paises]
    codigos_pos = [f["codigo"] for _, f in pos]
    for nombre, codigos in (("paises.csv", codigos_paises), ("paises_pos.csv", codigos_pos)):
        repetidos = {c for c, n in Counter(codigos).items() if n > 1}
        if repetidos:
            errores.append(f"{nombre}: códigos repetidos {sorted(repetidos)}")
    alfabetizacion = {f["codigo"]: numero(f.get("alfabetizacion_adultos")) for _, f in paises}
    for linea, f in pos:
        dato = alfabetizacion.get(f["codigo"])
        if dato is not None and f["indice_lectura"] in ESCALA and \
                int(f["indice_lectura"]) > tope_il(dato):
            errores.append(f"paises_pos.csv línea {linea} ({f['codigo']}): IL {f['indice_lectura']} supera "
                           f"el tope {tope_il(dato)} de una alfabetización del {dato} %")
    minimo_internet, tope_io = TOPE_IO_INTERNET
    for linea, f in paises:
        internet = numero(f.get("usuarios_internet"))
        if internet is not None and internet < minimo_internet and f["indice_operabilidad"] in ESCALA \
                and int(f["indice_operabilidad"]) > tope_io:
            errores.append(f"paises.csv línea {linea} ({f['codigo']}): IO {f['indice_operabilidad']} supera "
                           f"el tope {tope_io} de un {internet} % de usuarios de internet")
    faltan = set(codigos_paises) ^ set(codigos_pos)
    if faltan:
        errores.append(f"los dos archivos no tienen los mismos códigos; diferencia: {sorted(faltan)}")
    if errores:
        sys.exit("Errores en los CSV:\n  " + "\n  ".join(errores))

    pos_por_codigo = {f["codigo"]: f for _, f in pos}
    banda = {f["codigo"]: (numero(f["minimo_millones"]), numero(f["maximo_millones"]))
             for f in filas_csv(BANDA)} if BANDA.exists() else {}

    filas_gen, filas_pos, filas_final, registros = [], [], [], []
    excluidos_gen = excluidos_pos = 0
    # La regla vigente es ESCENARIOS_GEN[0]/ESCENARIOS_POS[0]: puntaje y exclusión salen de ahí, no de una
    # copia aparte, para que no puedan desincronizarse (escenarios.md los etiqueta "Vigente").
    _, puntaje_gen, excluido_gen = ESCENARIOS_GEN[0]
    _, puntaje_pos, excluido_pos = ESCENARIOS_POS[0]
    for _, f in paises:
        ig, io = int(f["indice_genealogia"]), int(f["indice_operabilidad"])
        p = pos_por_codigo[f["codigo"]]
        il, ip, ipl = int(p["indice_lectura"]), int(p["indice_pos"]), int(p["indice_pos_local"])
        d = {"ig": ig, "io": io, "il": il, "ip": ip, "ipl": ipl}
        pg, pp = puntaje_gen(d), puntaje_pos(d)
        excl_gen, excl_pos = excluido_gen(d), excluido_pos(d)
        excluidos_gen += excl_gen
        excluidos_pos += excl_pos
        filas_gen.append((excl_gen, -pg, clave_nombre(f["pais"]), [
            f["pais"], f["tipo"], f["region"], celda(f["poblacion_millones"]),
            celda(f["poblacion_historica_acumulada"]),
            celda(f["idh"]), celda(f["pib_per_capita_usd"]),
            celda(f["pib_per_capita_ppa_usd"]), celda(f["usuarios_internet"]), celda(f["emigrantes_pct"]),
            celda(f["libertad_fh"]), celda(f["democracia_eiu"]), celda(f["corrupcion_cpi"]), str(ig), str(io), str(pg), si_no(excl_gen), f["comentarios"],
        ]))
        local = lenguas[p["idioma_principal"].split(";")[0].strip()]
        filas_pos.append((excl_pos, -pp, clave_nombre(f["pais"]), [
            f["pais"], p["idioma_principal"], f["tipo"],
            celda(f["alfabetizacion_adultos"]), celda(f["usuarios_internet"]), str(il), str(ip), str(ipl),
            f"{int(local['palabras_anotadas']):,}".replace(",", " "), celda(local["paginas_web_pct"]),
            str(pp), si_no(excl_pos), p["comentarios_pos"],
        ]))
        registros.append({
            "c": f["codigo"], "n": f["pais"], "t": f["tipo"], "r": f["region"],
            **{clave: numero(f[columna]) for clave, columna in (
                ("pob", "poblacion_millones"), ("nac", "poblacion_historica_acumulada"), ("idh", "idh"),
                ("pib", "pib_per_capita_usd"), ("ppa", "pib_per_capita_ppa_usd"),
                ("alf", "alfabetizacion_adultos"), ("net", "usuarios_internet"), ("emi", "emigrantes_pct"),
                ("eiu", "democracia_eiu"), ("cpi", "corrupcion_cpi"))},
            "fh": f["libertad_fh"],
            "nmin": banda.get(f["codigo"], (None, None))[0], "nmax": banda.get(f["codigo"], (None, None))[1],
            "ig": ig, "io": io, "pg": pg, "xg": excl_gen, "cg": f["comentarios"],
            "lenguas": p["idioma_principal"], "local": local["lengua"], "il": il, "ip": ip, "ipl": ipl,
            "pal": int(local["palabras_anotadas"]), "web": numero(local["paginas_web_pct"]),
            "pp": pp, "xp": excl_pos, "cp": p["comentarios_pos"],
        })
        filas_final.append({
            "codigo": f["codigo"], "pais": f["pais"], "tipo": f["tipo"], "region": f["region"],
            "indice_genealogia": ig, "indice_operabilidad": io, "prioridad_genealogia": pg,
            "excluido_genealogia": si_no(excl_gen, ascii=True),
            "motivo_exclusion_genealogia":
                f"IO {io} (se excluye con IO <= {UMBRAL_GENEALOGIA}): {f['comentarios']}" if excl_gen else "",
            "indice_lectura": il, "indice_pos_local": ipl, "prioridad_pos": pp,
            "excluido_pos": si_no(excl_pos, ascii=True),
            "motivo_exclusion_pos":
                f"IP local {ipl} (se excluye con IP local <= {UMBRAL_POS}) e IO {io} (<= {UMBRAL_GENEALOGIA}): "
                f"la lengua local ({local['lengua']}) no tiene palabras anotadas en Universal Dependencies "
                "ni en MasakhaPOS, y el país es inviable para operar" if excl_pos else "",
        })

    marcas = desvios_por_pais(registros)
    vista = [{**d, "eg": [[puntaje(d), excluido(d)] for _, puntaje, excluido in ESCENARIOS_GEN],
              "ep": [[puntaje(d), excluido(d)] for _, puntaje, excluido in ESCENARIOS_POS],
              "sg": marcas.get(d["c"], {})} for d in registros]
    gen_ordenado = [c for *_, c in sorted(filas_gen, key=lambda x: (x[0], x[1], x[2]))]
    pos_ordenado = [c for *_, c in sorted(filas_pos, key=lambda x: (x[0], x[1], x[2]))]

    anios = anios_tipicos()
    anios_vista = {"pob": anios["poblacion_millones"], "idh": anios["idh"]}
    texto_gen = tabla_md(
        "Listado de países: genealogía",
        "Generado por `generar_tabla.py` desde `paises.csv`. No editar a mano. Población "
        f"{anios['poblacion_millones']} de Our World in Data; PIB nominal del Banco Mundial; PIB PPA "
        f"(Banco Mundial), IDH {anios['idh']} (PNUD), libertad (Freedom House {anios['libertad_fh']}), "
        f"democracia (EIU {anios['democracia_eiu']}) vía Gapminder y corrupción (Transparencia "
        f"Internacional {anios['corrupcion_cpi']}) vía Our World in Data. El año de cada dato está en `datos_detalle.csv`. "
        "Ver `README.md`, «Estado de los datos».",
        ["País", "Tipo", "Región", f"Población {anios['poblacion_millones']} (M)", "Nacidos en la historia (M)",
         f"IDH {anios['idh']}", f"PIB pc nominal {anios['pib_per_capita_usd']} (USD)",
         f"PIB pc PPA {anios['pib_per_capita_ppa_usd']} ($ int. 2021)",
         "Internet (% pob.)", "Emigrantes (% pob.)", "Libertad (Freedom House)",
         "Democracia (EIU, 0–100)", "Corrupción (CPI, 100 = limpio)", "Genealogía (IG)",
         "Operabilidad (IO)", "Prioridad", "Excluido", "Comentarios"],
        gen_ordenado)
    texto_pos = tabla_md(
        "Listado de países: etiquetador POS",
        "Generado por `generar_tabla.py` desde `paises.csv` y `paises_pos.csv`. No editar a mano. "
        "Alfabetización de la UNESCO e internet del Banco Mundial, vía Gapminder (último dato de cada "
        "país). IP sale de las palabras anotadas de cada lengua (Universal Dependencies y MasakhaPOS); "
        "el texto web, de Common Crawl. IL es juicio propio con topes por alfabetización. Ver "
        "`README.md`, «Etiquetador POS».",
        ["País", "Idiomas (local primero)", "Tipo", "Alfabetización adultos (%)", "Internet (% pob.)",
         "Lectura (IL)", "IP (mejor lengua)", "IP local", "Palabras anotadas (lengua local)",
         "Texto web (% páginas, lengua local)", "Prioridad (IL × IP local)", "Excluido", "Comentarios"],
        pos_ordenado)

    exportadas = exportes.filas([f for _, f in paises], pos_por_codigo,
                                {f["codigo"]: f for f in filas_final}, banda)
    salidas = [(SALIDA_GENEALOGIA, texto_gen), (SALIDA_POS, texto_pos),
               (SALIDA_FINAL, texto_csv(COLUMNAS_FINAL, filas_final)), (SALIDA_VISTA, vista_html(vista, anios_vista)),
               (SALIDA_ESCENARIOS, escenarios_md(registros)),
               (SALIDA_SUGERENCIAS, sugerencias_md(registros)),
               (SALIDA_JSON, exportes.json_texto(exportadas)), (SALIDA_SQL, exportes.sql_texto(exportadas)),
               (README, readme_con_resumen(resumen_md(registros, niveles)))]
    desactualizadas = comprobar_o_escribir(salidas, comprobar)
    if comprobar and desactualizadas:
        sys.exit(f"No están al día: {', '.join(desactualizadas)}. "
                 "Ejecuta python3 generar_tabla.py y confirma el resultado.")

    accion = "al día" if comprobar else "escritas"
    print(f"{len(paises)} países. Genealogía: {excluidos_gen} excluidos ({SALIDA_GENEALOGIA.name}). "
          f"POS: {excluidos_pos} excluidos ({SALIDA_POS.name}). Tablas, {SALIDA_FINAL.name}, "
          f"{SALIDA_VISTA.name}, {SALIDA_ESCENARIOS.name}, {SALIDA_SUGERENCIAS.name} y exportes/ {accion}.")


if __name__ == "__main__":
    main(comprobar="--comprobar" in sys.argv[1:])
