"""Vectores de prueba."""
import datetime
import hashlib
import json
import zodiaco
from generar_constantes import IDIOMAS
from generar_exportar import publicos
from generar_validar_base import _dias_del_anio
from generar_vectores_casos import (
    CASOS_DE_ERROR, FECHAS_NUMEROLOGICAS, FUNCIONES_CON_FECHA, INSTANTES, INSTANTES_LUNARES, MUESTRA_DE_CUALIDADES, _claves_de_arboles,
    _consultas_por_nombre,
)


def _compacto(valor):
    """El JSON de un valor en una línea, sin espacios y con los caracteres tal cual."""
    return json.dumps(valor, ensure_ascii=False, separators=(",", ":"))


def vectores_de(datos):
    """datos/vectores.json: las respuestas de zodiaco.py a un conjunto fijo de entradas.

    Es la referencia que comparten todos los ports (php/ hoy): cada uno los lee y comprueba que da lo
    mismo. Lo genera esta función con zodiaco.py, así que Python manda y --comprobar avisa si cambia.
    """
    return _formatear(_armar_cuerpo(datos))


def _animal_chino_de_cada_anio(datos):
    filas = []
    for anio in range(1900, 2100):
        a = zodiaco.animal_chino(anio, datos)
        filas.append([anio, a["signo"]["id"], a["tronco"]["hanzi"], a["elemento_del_anio"], a["polaridad"]])
    return filas


def _animal_chino_en_los_cambios_de_anio(datos):
    """El año lunar de la víspera y del día del Año Nuevo lunar de cada año."""
    return [[fecha.isoformat(), zodiaco.animal_chino_de_fecha(fecha, datos)["anio_lunar"]]
            for _, dia in sorted(zodiaco.fechas_anio_nuevo().items())
            for fecha in (dia - datetime.timedelta(days=1), dia)]


def _animal_chino_de_instantes(datos):
    filas = []
    for texto in INSTANTES:
        x = zodiaco.animal_chino_de_fecha(datetime.datetime.fromisoformat(texto), datos)
        filas.append([texto, x["anio_lunar"], x["signo"]["id"]])
    return filas


def _compatibilidades(datos):
    """Cada par de signos del mismo zodiaco (occidental y chino), en el orden de los datos."""
    filas = []
    for tipo in ("occidental", "chino"):
        del_tipo = [s["id"] for s in zodiaco._signos_de(tipo, datos)]
        for a in del_tipo:
            for b in del_tipo:
                c = zodiaco.compatibilidad(a, b, datos)
                filas.append([a, b, c["relaciones"], c["afinidad"]])
    return filas


def _mes_dia(dia):
    return dia.strftime("%m-%d")


def _ids(signos):
    return None if signos is None else [s["id"] for s in signos]


def _decanato_de(dia, sistema, datos):
    d = zodiaco.decanato(dia, sistema, datos)
    return [_mes_dia(dia), d["signo"]["id"], d["numero"], d["regente"], d["signo_regente"]["id"]]


def _espiritu_de(dia, datos):
    """El ángel (número, id y coro), su tramo y el demonio de un día."""
    a, x = zodiaco.angel_de_fecha(dia, datos), zodiaco.demonio_de_fecha(dia, datos)
    return [_mes_dia(dia), a["angel"]["numero"], a["angel"]["id"], a["coro"], x["demonio"]["id"], a["tramo"]]


def _arbol_celta_de(dia):
    celta = zodiaco.arbol_celta(dia)
    return [_mes_dia(dia), celta and [celta["mes"]["id"], celta["arbol"]["id"]]]


def _arbol_de(dia):
    h = zodiaco.arbol_de_fecha(dia)
    return [_mes_dia(dia), h["arbol"]["id"], h["tramo"]]


def _nakshatra_de(instante):
    n = zodiaco.nakshatra_de_instante(datetime.datetime.fromisoformat(instante))
    return [instante, n["nakshatra"]["numero"], round(n["longitud_sideral"], 6)]


def _frases(consulta, claves, muestra):
    """Las frases de `consulta(*clave, idioma)`: todas en español y la muestra en los demás."""
    return {c: [[*k, consulta(*k, c)] for k in (claves if c == "es" else muestra)] for c in IDIOMAS}


def _huellas(consulta, claves):
    """La huella SHA-256 de las frases de todas las claves, una por línea, en cada idioma: las comprueba todas sin guardarlas."""
    return {c: hashlib.sha256("\n".join(consulta(*k, c) for k in claves).encode("utf-8")).hexdigest() for c in IDIOMAS}


def _vectores_de_signos(datos, dias):
    occidentales, chinos = (zodiaco._signos_de(tipo, datos) for tipo in ("occidental", "chino"))
    return {
        "version": datos["version"],
        "signo_occidental": {
            sistema: [[_mes_dia(d), zodiaco.signo_occidental(d, sistema, datos)["id"]] for d in dias] for sistema in zodiaco.SISTEMAS
        },
        "cuspide": [[_mes_dia(d), _ids(zodiaco.cuspide(d, "tropical", 1, datos))] for d in dias],
        "animal_chino": _animal_chino_de_cada_anio(datos),
        "animal_chino_de_fecha": _animal_chino_en_los_cambios_de_anio(datos),
        "animal_chino_de_instante": _animal_chino_de_instantes(datos),
        "nombre_del_anio": {c: [zodiaco.nombre_del_anio(a, c, datos) for a in range(2020, 2036)] for c in IDIOMAS},
        "compatibilidad": _compatibilidades(datos),
        "decanato": {sistema: [_decanato_de(d, sistema, datos) for d in dias] for sistema in zodiaco.SISTEMAS},
        "regentes_de_decanatos": {s["id"]: zodiaco.regentes_de_decanatos(s["id"], datos) for s in occidentales},
        "tramos_de_decanatos": {
            sistema: {s["id"]: zodiaco.tramos_de_decanatos(s, sistema) for s in occidentales} for sistema in zodiaco.SISTEMAS
        },
        "anios_del_animal": {s["id"]: zodiaco.anios_del_animal(s["id"], 1900, 2099, datos) for s in chinos},
        "revision": {c: datos["revision"][c] for c in IDIOMAS},
    }


def _vectores_de_espiritus(datos, dias):
    los_144 = [(t, n) for t in zodiaco.TIPOS_DE_ESPIRITU for n in range(1, 73)]
    return {
        "espiritu_de_fecha": [_espiritu_de(d, datos) for d in dias],
        "tramos_de_espiritus": {
            s["id"]: zodiaco.tramos_de_espiritus(s["id"], datos=datos) for s in zodiaco._signos_de("occidental", datos)
        },
        "cualidades_de": _frases(zodiaco.cualidades_de, los_144, MUESTRA_DE_CUALIDADES),
        "cualidades_de_sha256": _huellas(zodiaco.cualidades_de, los_144),
    }


def _vectores_de_arboles(dias):
    claves = _claves_de_arboles()
    return {
        "arbol_celta": [_arbol_celta_de(d) for d in dias],
        "arbol_de_fecha": [_arbol_de(d) for d in dias],
        "nakshatra_de_instante": [_nakshatra_de(i) for i in INSTANTES_LUNARES],
        "rasgos_de": _frases(zodiaco.rasgos_de, claves, claves[::7]),
        "claves_de_arboles": [list(k) for k in claves],  # las 61, para que el port no las reconstruya
        "rasgos_de_sha256": _huellas(zodiaco.rasgos_de, claves),
    }


def _vectores_de_numerologia():
    fecha = datetime.date.fromisoformat
    numeros = [(n["numero"],) for n in zodiaco.cargar_numerologia()["numeros"]]
    return {
        "camino_de_vida": [[f, zodiaco.camino_de_vida(fecha(f))] for f in FECHAS_NUMEROLOGICAS],
        "anio_personal": [[f, anio, zodiaco.anio_personal(fecha(f), anio)] for f in FECHAS_NUMEROLOGICAS[::13] for anio in (1999, 2026)],
        "reducir_numero": [[n, zodiaco.reducir_numero(n), zodiaco.reducir_numero(n, False)] for n in [*range(200), 999, 1999, 29999]],
        "rasgos_de_numero": _frases(zodiaco.rasgos_de_numero, numeros, numeros[9:]),
    }


def _armar_cuerpo(datos):
    """Los vectores como un dict, antes de darles forma de texto. El orden de las claves es el del archivo."""
    dias = _dias_del_anio(2024)  # bisiesto: entra también el 29/02
    return {
        **_vectores_de_signos(datos, dias),
        **_vectores_de_espiritus(datos, dias),
        **_vectores_de_arboles(dias),
        **_vectores_de_numerologia(),
        "espiritu_por_nombre": _consultas_por_nombre(),
        "funciones_con_fecha": list(FUNCIONES_CON_FECHA),
        "errores": [{"funcion": f, "args": a} for f, a in CASOS_DE_ERROR],
    }


def _formatear(cuerpo):
    """El texto de datos/vectores.json: una línea por entrada de primer nivel y cada vector en una línea, para que el diff sea corto."""
    lineas = []
    for clave, valor in cuerpo.items():
        if isinstance(valor, dict) and clave != "revision":
            sub = []
            for k, v in valor.items():
                if isinstance(v, list) and len(v) > 40:  # una línea por entrada, como las listas de primer nivel
                    v = "[\n" + ",\n".join("      " + _compacto(x) for x in v) + "\n    ]"
                else:
                    v = _compacto(v)
                sub.append(f"    {json.dumps(k, ensure_ascii=False)}: {v}")
            texto = "{\n" + ",\n".join(sub) + "\n  }"
        elif isinstance(valor, list):
            texto = "[\n" + ",\n".join("    " + _compacto(v) for v in valor) + "\n  ]"
        else:
            texto = _compacto(valor)
        lineas.append(f"  {json.dumps(clave)}: {texto}")
    return "{\n" + ",\n".join(lineas) + "\n}\n"


__all__ = publicos(globals())
