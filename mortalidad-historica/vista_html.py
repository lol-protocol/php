"""vista.html: las tablas que lleva la vista y su plantilla."""
import json
from comun import (
    CALIDADES, CAUSAS_DELICADAS, CONFIANZAS, DATOS, ESTADOS, GRUPOS_CAUSA, HERENCIAS, IDIOMAS, INICIOS, POR_IDIOMA, RAIZ,
    RE_FECHA, RESULTADOS_REVISION, cie10_compacto, escritura_coherente, huella,
    RE_CIE10, RE_ID, RE_MONDO, RE_PAIS, REGIONES, SEXOS, leer_csv,
)
from validacion_base import COLUMNAS


VISTA_PLANTILLA = RAIZ / "vista_plantilla.html"


MODULO_JS = RAIZ / "js" / "mortalidad.js"


def tablas_para_la_vista(datos):
    """Las tablas en columnas que incrusta vista.html: {nombre: {"columnas": [...], "filas": [[...]]}}."""
    tablas = {}
    for nombre in ("paises", "causas_modernas", "causas_historicas", "epidemias", "hitos_registro", "londres_muertes", "inglaterra_tasas", "revisiones", "modelo_logcuadratico"):
        columnas = COLUMNAS[nombre]
        tablas[nombre] = {"columnas": columnas, "filas": [[f[c] for c in columnas] for f in datos[nombre]]}
    # La esperanza de vida es la tabla grande: solo las columnas que usan las consultas, y con números.
    columnas = ["codigo", "desde", "hasta", "sexo", "edad", "esperanza_restante", "supervivencia_hasta_edad",
                "incertidumbre_baja", "incertidumbre_alta"]
    tablas["esperanza_vida"] = {"columnas": columnas, "filas": [
        [f["codigo"], int(f["desde"]), int(f["hasta"]), f["sexo"], int(f["edad"]), float(f["esperanza_restante"]),
         float(f["supervivencia_hasta_edad"]) if f["supervivencia_hasta_edad"] else None,
         float(f["incertidumbre_baja"]) if f["incertidumbre_baja"] else None,
         float(f["incertidumbre_alta"]) if f["incertidumbre_alta"] else None]
        for f in datos["esperanza_vida"]]}
    return tablas


def vista(datos):
    """vista.html: la plantilla con el módulo JS y los datos incrustados (un solo archivo, sin servidor)."""
    def incrustar(valor):
        # «</» dentro de un <script> cerraría la etiqueta antes de tiempo.
        return json.dumps(valor, ensure_ascii=False, separators=(",", ":")).replace("</", "<\\/")
    idiomas = [[codigo, nombre, propio, rtl] for codigo, (nombre, propio, rtl) in IDIOMAS.items()]
    html = VISTA_PLANTILLA.read_text(encoding="utf-8")
    for marca in ("/*MODULO*/", "/*TABLAS*/", "/*IDIOMAS*/"):
        if html.count(marca) != 1:
            raise SystemExit(f"vista_plantilla.html debe tener exactamente una marca {marca}")
    modulo = MODULO_JS.read_text(encoding="utf-8")
    if "</script" in modulo.lower():
        raise SystemExit("js/mortalidad.js no puede contener «</script»")
    return (html.replace("/*MODULO*/", modulo.rstrip("\n"))
            .replace("/*TABLAS*/", incrustar(tablas_para_la_vista(datos)))
            .replace("/*IDIOMAS*/", incrustar(idiomas)))


# Lo que reexporta la fachada con `import *`: lo definido aquí, no lo importado.
__all__ = [n for n, v in list(globals().items()) if not n.startswith("_") and (n.isupper() or getattr(v, "__module__", None) == __name__)]
