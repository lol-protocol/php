"""vista.html: las tablas que lleva la vista y su plantilla."""
import json
from comun import IDIOMAS, RAIZ
from validacion_base import COLUMNAS


VISTA_PLANTILLA = RAIZ / "vista_plantilla.html"


MODULO_JS = RAIZ / "js" / "mortalidad.js"


MODULOS_JS = RAIZ / "js" / "mortalidad"  # un módulo por tema; el orden está en modulos.json


VISTA_JS = RAIZ / "js" / "vista.js"


SECCIONES_JS = RAIZ / "js" / "vista"  # un módulo por sección; el orden está en modulos.json


def _numero_o_nulo(texto):
    """El número de un campo, o None si está vacío."""
    return float(texto) if texto else None


def tablas_para_la_vista(datos):
    """Las tablas en columnas que incrusta vista.html: {nombre: {"columnas": [...], "filas": [[...]]}}."""
    tablas = {}
    for nombre in ("paises", "causas_modernas", "causas_historicas", "epidemias", "hitos_registro", "londres_muertes", "inglaterra_tasas", "revisiones", "modelo_logcuadratico"):
        columnas = COLUMNAS[nombre]
        tablas[nombre] = {"columnas": columnas, "filas": [[fila[c] for c in columnas] for fila in datos[nombre]]}
    # La esperanza de vida es la tabla grande: solo las columnas que usan las consultas, y con números.
    columnas = ["codigo", "desde", "hasta", "sexo", "edad", "esperanza_restante", "supervivencia_hasta_edad",
                "incertidumbre_baja", "incertidumbre_alta"]
    tablas["esperanza_vida"] = {"columnas": columnas, "filas": [
        [fila["codigo"], int(fila["desde"]), int(fila["hasta"]), fila["sexo"], int(fila["edad"]), float(fila["esperanza_restante"]),
         _numero_o_nulo(fila["supervivencia_hasta_edad"]), _numero_o_nulo(fila["incertidumbre_baja"]),
         _numero_o_nulo(fila["incertidumbre_alta"])]
        for fila in datos["esperanza_vida"]]}
    return tablas


def _js_para_incrustar(ruta):
    """El JS de `ruta`, listo para ir dentro de un <script>: uno que lo cerrara antes de tiempo es un error."""
    codigo = ruta.read_text(encoding="utf-8")
    if "</script" in codigo.lower():
        raise SystemExit(f"js/{ruta.name} no puede contener «</script»")
    return codigo.rstrip("\n")


def _con_modulos(carpeta, principal):
    """El JS de los módulos de `carpeta` (en el orden de su modulos.json) y, al final, el de `principal`, listo para incrustar."""
    orden = json.loads((carpeta / "modulos.json").read_text(encoding="utf-8"))
    return "\n".join([_js_para_incrustar(carpeta / f"{nombre}.js") for nombre in orden] + [_js_para_incrustar(principal)])


def vista(datos):
    """vista.html: la plantilla con el módulo JS y los datos incrustados (un solo archivo, sin servidor)."""
    def incrustar(valor):
        # «</» dentro de un <script> cerraría la etiqueta antes de tiempo.
        return json.dumps(valor, ensure_ascii=False, separators=(",", ":")).replace("</", "<\\/")
    idiomas = [[codigo, nombre, propio, rtl] for codigo, (nombre, propio, rtl) in IDIOMAS.items()]
    html = VISTA_PLANTILLA.read_text(encoding="utf-8")
    for marca in ("/*MODULO*/", "/*VISTA*/", "/*TABLAS*/", "/*IDIOMAS*/"):
        if html.count(marca) != 1:
            raise SystemExit(f"vista_plantilla.html debe tener exactamente una marca {marca}")
    return (html.replace("/*MODULO*/", _con_modulos(MODULOS_JS, MODULO_JS))
            .replace("/*VISTA*/", _con_modulos(SECCIONES_JS, VISTA_JS))
            .replace("/*TABLAS*/", incrustar(tablas_para_la_vista(datos)))
            .replace("/*IDIOMAS*/", incrustar(idiomas)))
