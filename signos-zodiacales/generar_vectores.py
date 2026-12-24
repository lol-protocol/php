"""Vectores de prueba."""
import datetime
import hashlib
import json
import zodiaco
from generar_constantes import IDIOMAS
from generar_vectores_casos import CASOS_DE_ERROR, FECHAS_NUMEROLOGICAS, INSTANTES, INSTANTES_LUNARES, MUESTRA_DE_CUALIDADES, _claves_de_arboles, _consultas_por_nombre, _dias_del_anio_bisiesto


def _signos_de(datos, tipo):
    """Los signos de un tipo («occidental» o «chino») en el orden de los datos."""
    return [s for s in datos["signos"] if s["tipo"] == tipo]


def _compacto(valor):
    """El JSON de un valor en una línea, sin espacios y con los caracteres tal cual."""
    return json.dumps(valor, ensure_ascii=False, separators=(",", ":"))


def vectores_de(datos):
    """datos/vectores.json: las respuestas de zodiaco.py a un conjunto fijo de entradas.

    Es la referencia que comparten todos los ports (php/ hoy): cada uno los lee y comprueba que da lo
    mismo. Lo genera esta función con zodiaco.py, así que Python manda y --comprobar avisa si cambia.
    """
    return _formatear(_armar_cuerpo(datos))


def _huella(frases):
    """La huella SHA-256 de unas frases, una por línea: comprueba todas sin guardarlas."""
    return hashlib.sha256("\n".join(frases).encode("utf-8")).hexdigest()


def _todos_los_espiritus():
    """Los 144 pares (tipo, número) de los ángeles y los demonios."""
    return [(t, n) for t in zodiaco.TIPOS_DE_ESPIRITU for n in range(1, 73)]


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
        del_tipo = [s["id"] for s in _signos_de(datos, tipo)]
        for a in del_tipo:
            for b in del_tipo:
                c = zodiaco.compatibilidad(a, b, datos)
                filas.append([a, b, c["relaciones"], c["afinidad"]])
    return filas


def _espiritu_de(dia, datos):
    """El ángel (número, id y coro), su tramo y el demonio de un día."""
    a, x = zodiaco.angel_de_fecha(dia, datos), zodiaco.demonio_de_fecha(dia, datos)
    return [dia.strftime("%m-%d"), a["angel"]["numero"], a["angel"]["id"], a["coro"], x["demonio"]["id"], a["tramo"]]


def _armar_cuerpo(datos):
    """Los vectores como un dict, antes de darles forma de texto."""
    dias = _dias_del_anio_bisiesto()
    claves = _claves_de_arboles()
    ids = lambda signos: None if signos is None else [s["id"] for s in signos]
    return {
        "version": datos["version"],
        "signo_occidental": {
            sistema: [[d.strftime("%m-%d"), zodiaco.signo_occidental(d, sistema, datos)["id"]] for d in dias]
            for sistema in zodiaco.SISTEMAS
        },
        "cuspide": [[d.strftime("%m-%d"), ids(zodiaco.cuspide(d, "tropical", 1, datos))] for d in dias],
        "animal_chino": _animal_chino_de_cada_anio(datos),
        "animal_chino_de_fecha": _animal_chino_en_los_cambios_de_anio(datos),
        "animal_chino_de_instante": _animal_chino_de_instantes(datos),
        "nombre_del_anio": {c: [zodiaco.nombre_del_anio(a, c, datos) for a in range(2020, 2036)] for c in IDIOMAS},
        "compatibilidad": _compatibilidades(datos),
        "decanato": {
            sistema: [
                [d.strftime("%m-%d"), x["signo"]["id"], x["numero"], x["regente"], x["signo_regente"]["id"]]
                for d in dias for x in [zodiaco.decanato(d, sistema, datos)]
            ]
            for sistema in zodiaco.SISTEMAS
        },
        "regentes_de_decanatos": {
            s["id"]: zodiaco.regentes_de_decanatos(s["id"], datos) for s in _signos_de(datos, "occidental")
        },
        "tramos_de_decanatos": {
            sistema: {s["id"]: zodiaco.tramos_de_decanatos(s, sistema) for s in _signos_de(datos, "occidental")}
            for sistema in zodiaco.SISTEMAS
        },
        "anios_del_animal": {
            s["id"]: zodiaco.anios_del_animal(s["id"], 1900, 2099, datos) for s in _signos_de(datos, "chino")
        },
        "revision": {c: datos["revision"][c] for c in IDIOMAS},
        "espiritu_de_fecha": [_espiritu_de(d, datos) for d in dias],
        "tramos_de_espiritus": {
            s["id"]: zodiaco.tramos_de_espiritus(s["id"], datos=datos) for s in _signos_de(datos, "occidental")
        },
        "cualidades_de": {
            codigo: [[t, n, zodiaco.cualidades_de(t, n, codigo)]
                     for t, n in (MUESTRA_DE_CUALIDADES if codigo != "es" else _todos_los_espiritus())]
            for codigo in IDIOMAS
        },
        # Huella de las 144 frases de cada idioma: comprueba todas sin guardarlas (las muestras de arriba dicen cuál).
        "cualidades_de_sha256": {
            codigo: _huella(zodiaco.cualidades_de(t, n, codigo) for t, n in _todos_los_espiritus())
            for codigo in IDIOMAS
        },
        "arbol_celta": [[d.strftime("%m-%d"), (c["mes"]["id"], c["arbol"]["id"]) if (c := zodiaco.arbol_celta(d)) else None] for d in dias],
        "arbol_de_fecha": [[d.strftime("%m-%d"), h["arbol"]["id"], h["tramo"]] for d in dias for h in [zodiaco.arbol_de_fecha(d)]],
        "nakshatra_de_instante": [
            [i, n["nakshatra"]["numero"], round(n["longitud_sideral"], 6)]
            for i in INSTANTES_LUNARES for n in [zodiaco.nakshatra_de_instante(datetime.datetime.fromisoformat(i))]
        ],
        "rasgos_de": {
            codigo: [[s, k, zodiaco.rasgos_de(s, k, codigo)]
                     for s, k in (claves if codigo == "es" else claves[::7])]
            for codigo in IDIOMAS
        },
        "claves_de_arboles": [list(k) for k in claves],  # las 61, para que el port no las reconstruya
        "rasgos_de_sha256": {
            codigo: _huella(zodiaco.rasgos_de(s, k, codigo) for s, k in claves)
            for codigo in IDIOMAS
        },
        "camino_de_vida": [[f, zodiaco.camino_de_vida(datetime.date.fromisoformat(f))] for f in FECHAS_NUMEROLOGICAS],
        "anio_personal": [[f, anio, zodiaco.anio_personal(datetime.date.fromisoformat(f), anio)]
                          for f in FECHAS_NUMEROLOGICAS[::13] for anio in (1999, 2026)],
        "reducir_numero": [[n, zodiaco.reducir_numero(n), zodiaco.reducir_numero(n, False)] for n in list(range(0, 200)) + [999, 1999, 29999]],
        "rasgos_de_numero": {
            codigo: [[n["numero"], zodiaco.rasgos_de_numero(n["numero"], codigo)]
                     for n in zodiaco.cargar_numerologia()["numeros"][(0 if codigo == "es" else 9):]]
            for codigo in IDIOMAS
        },
        "espiritu_por_nombre": _consultas_por_nombre(),
        "errores": [{"funcion": f, "args": a} for f, a in CASOS_DE_ERROR],
    }


def _formatear(cuerpo):
    """El texto de datos/vectores.json: una línea por entrada de primer nivel y cada vector en una línea."""
    # Una línea por entrada de primer nivel y cada vector en una línea: se lee y el diff es corto.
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


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
